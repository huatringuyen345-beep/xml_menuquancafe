<?php
declare(strict_types=1);

// Đọc danh sách hóa đơn và các món trong từng hóa đơn từ don-hang.xml.
function api_orders_read(): array
{
    $root = api_xml_document(API_ORDERS_FILE);
    $orders = [];
    foreach ($root->order as $element) {
        $items = [];
        foreach ($element->items->item ?? [] as $item) {
            $items[] = [
                'id' => (int) api_xml_text($item, 'id', '0'),
                'name' => api_xml_text($item, 'name'),
                'price' => (int) api_xml_text($item, 'price', '0'),
                'quantity' => (int) api_xml_text($item, 'quantity', '1'),
            ];
        }
        $orders[] = [
            'id' => api_xml_text($element, 'id'),
            'table' => api_xml_text($element, 'table'),
            'mode' => api_xml_text($element, 'mode', 'Tại quán'),
            'customer' => api_xml_text($element, 'customer'),
            'employee' => api_xml_text($element, 'employee', 'admin'),
            'payment' => api_xml_text($element, 'payment', 'Tiền mặt'),
            'discount' => (int) api_xml_text($element, 'discount', '0'),
            'tax' => (int) api_xml_text($element, 'tax', '0'),
            'total' => (int) api_xml_text($element, 'total', '0'),
            'status' => api_xml_text($element, 'status', 'Đã thanh toán'),
            'created_at' => api_xml_text($element, 'created_at'),
            'items' => $items,
        ];
    }
    return $orders;
}

// Thêm một hóa đơn mới vào don-hang.xml.
function api_orders_append(array $order): void
{
    $root = api_xml_document(API_ORDERS_FILE);
    $element = $root->addChild('order');
    foreach (['id', 'table', 'mode', 'customer', 'employee', 'payment', 'discount', 'tax', 'total', 'status', 'created_at'] as $field) {
        $element->addChild($field, htmlspecialchars((string) $order[$field], ENT_XML1 | ENT_QUOTES, 'UTF-8'));
    }
    $itemsElement = $element->addChild('items');
    foreach ($order['items'] as $item) {
        $itemElement = $itemsElement->addChild('item');
        foreach (['id', 'name', 'price', 'quantity'] as $field) {
            $itemElement->addChild($field, htmlspecialchars((string) $item[$field], ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        }
    }
    api_save_xml(API_ORDERS_FILE, $root);
}

// Dựng tài liệu XML cho một hoặc nhiều hóa đơn; dùng cho nút "Xuất XML".
function api_orders_export_xml(array $orders): string
{
    $document = new DOMDocument('1.0', 'UTF-8');
    $document->formatOutput = true;

    // Thêm thẻ con chứa văn bản; createTextNode tự escape &, <, > nên an toàn với tên món/khách.
    $addText = static function (DOMElement $parent, string $name, string|int $value) use ($document): void {
        $child = $document->createElement($name);
        $child->appendChild($document->createTextNode((string) $value));
        $parent->appendChild($child);
    };

    $root = $document->createElement('invoices');
    $root->setAttribute('count', (string) count($orders));
    $root->setAttribute('exported_at', (new DateTimeImmutable())->format('Y-m-d\TH:i:s'));
    $document->appendChild($root);

    foreach ($orders as $order) {
        $invoice = $document->createElement('invoice');
        $invoice->setAttribute('id', $order['id']);
        $root->appendChild($invoice);

        $addText($invoice, 'created_at', $order['created_at']);
        $addText($invoice, 'table', $order['table']);
        $addText($invoice, 'mode', $order['mode']);
        $addText($invoice, 'customer', $order['customer']);
        $addText($invoice, 'employee', $order['employee']);
        $addText($invoice, 'payment', $order['payment']);
        $addText($invoice, 'status', $order['status']);

        $itemsElement = $document->createElement('items');
        $invoice->appendChild($itemsElement);
        $subtotal = 0;
        foreach ($order['items'] as $item) {
            $amount = $item['price'] * $item['quantity'];
            $subtotal += $amount;

            $itemElement = $document->createElement('item');
            $itemElement->setAttribute('id', (string) $item['id']);
            $itemsElement->appendChild($itemElement);
            $addText($itemElement, 'name', $item['name']);
            $addText($itemElement, 'price', $item['price']);
            $addText($itemElement, 'quantity', $item['quantity']);
            $addText($itemElement, 'amount', $amount);
        }

        $addText($invoice, 'subtotal', $subtotal);
        $addText($invoice, 'discount', $order['discount']);
        $addText($invoice, 'tax', $order['tax']);
        $addText($invoice, 'total', $order['total']);
    }

    $xml = $document->saveXML();
    if ($xml === false) {
        throw new RuntimeException('Không thể tạo tệp XML hóa đơn.');
    }
    return $xml;
}

// Tổng hợp doanh thu, số đơn, giảm giá, top món và doanh thu theo thanh toán.
function api_orders_report(array $orders): array
{
    $productTotals = [];
    $paymentTotals = [];
    $dailyTotals = [];
    $hourlyTotals = [];
    $customerTotals = [];
    $todayCustomerTotals = [];
    $revenue = 0;
    $discount = 0;
    $quantity = 0;
    $today = (new DateTimeImmutable())->format('Y-m-d');
    $todayRevenue = 0;
    $todayOrders = 0;
    foreach ($orders as $order) {
        $revenue += $order['total'];
        $discount += $order['discount'];
        $paymentTotals[$order['payment']] = ($paymentTotals[$order['payment']] ?? 0) + $order['total'];
        $date = substr($order['created_at'], 0, 10);
        $hour = substr($order['created_at'], 11, 2);
        $dailyTotals[$date] = ($dailyTotals[$date] ?? 0) + $order['total'];
        if ($hour !== '') {
            $hourlyTotals[$hour] = ($hourlyTotals[$hour] ?? 0) + 1;
        }
        if ($date === $today) {
            $todayRevenue += $order['total'];
            $todayOrders++;
        }
        $customer = trim($order['customer']);
        if ($customer !== '') {
            $customerKey = mb_strtolower($customer, 'UTF-8');
            $customerTotals[$customerKey] = true;
            if ($date === $today) {
                $todayCustomerTotals[$customerKey] = true;
            }
        }
        foreach ($order['items'] as $item) {
            $productTotals[$item['name']] = ($productTotals[$item['name']] ?? 0) + $item['quantity'];
            $quantity += $item['quantity'];
        }
    }
    $topProducts = [];
    foreach ($productTotals as $name => $itemQuantity) {
        $topProducts[] = ['name' => $name, 'quantity' => $itemQuantity];
    }
    usort($topProducts, static fn(array $left, array $right): int => $right['quantity'] <=> $left['quantity']);

    $daily = [];
    for ($offset = 6; $offset >= 0; $offset--) {
        $date = (new DateTimeImmutable())->modify("-{$offset} days")->format('Y-m-d');
        $daily[] = [
            'date' => $date,
            'label' => (new DateTimeImmutable($date))->format('d/m'),
            'revenue' => $dailyTotals[$date] ?? 0,
        ];
    }

    $hourly = [];
    foreach ($hourlyTotals as $hour => $count) {
        $hourly[] = ['hour' => (int) $hour, 'orders' => $count];
    }
    usort($hourly, static fn(array $left, array $right): int => $right['orders'] <=> $left['orders']);

    return [
        'revenue' => $revenue,
        'orders' => count($orders),
        'discount' => $discount,
        'quantity' => $quantity,
        'average_order' => count($orders) ? (int) round($revenue / count($orders)) : 0,
        'today_revenue' => $todayRevenue,
        'today_orders' => $todayOrders,
        'customers' => count($customerTotals),
        'today_customers' => count($todayCustomerTotals),
        'daily' => $daily,
        'peak_hour' => $hourly[0] ?? null,
        'top_products' => array_slice($topProducts, 0, 5),
        'payments' => (object) $paymentTotals,
    ];
}

// Kiểm tra dữ liệu giỏ hàng, tính giảm giá/thuế/tổng tiền và lưu hóa đơn.
function api_order_create(array $payload): array
{
    $items = $payload['items'] ?? [];
    if (!is_array($items) || !array_is_list($items) || $items === []) {
        throw new InvalidArgumentException('Đơn hàng phải có ít nhất một món.');
    }

    $orderableItemIds = [];
    foreach (api_menu_read() as $menuItem) {
        if (api_menu_status_is_orderable($menuItem['status'])) {
            $orderableItemIds[$menuItem['id']] = true;
        }
    }

    $subtotal = 0;
    foreach ($items as &$item) {
        if (!is_array($item)
            || !is_int($item['id'] ?? null)
            || !is_string($item['name'] ?? null)
            || !is_int($item['price'] ?? null)
            || $item['price'] < 0
            || !is_int($item['quantity'] ?? null)
            || $item['quantity'] < 1
        ) {
            throw new InvalidArgumentException('Thông tin món trong đơn hàng không hợp lệ.');
        }
        if (!isset($orderableItemIds[$item['id']])) {
            throw new InvalidArgumentException('Món đã tạm hết hoặc không còn được bán.');
        }
        $subtotal += $item['price'] * $item['quantity'];
        $item = array_intersect_key($item, array_flip(['id', 'name', 'price', 'quantity']));
    }
    unset($item);

    $discount = max(0, filter_var($payload['discount'] ?? 0, FILTER_VALIDATE_INT) ?: 0);
    $taxRate = $payload['taxRate'] ?? 0;
    if (!is_numeric($taxRate) || (float) $taxRate < 0) {
        throw new InvalidArgumentException('Thuế suất không hợp lệ.');
    }
    $taxable = max(0, $subtotal - $discount);
    $tax = (int) round($taxable * (float) $taxRate / 100);
    $now = new DateTimeImmutable();
    $order = [
        'id' => 'HD' . $now->format('YmdHis'),
        'table' => (string) ($payload['table'] ?? ''),
        'mode' => (string) ($payload['mode'] ?? 'Tại quán'),
        'customer' => (string) ($payload['customer'] ?? ''),
        'employee' => (string) ($payload['employee'] ?? 'admin'),
        'payment' => (string) ($payload['payment'] ?? 'Tiền mặt'),
        'discount' => $discount,
        'tax' => $tax,
        'total' => $taxable + $tax,
        'status' => 'Đã thanh toán',
        'created_at' => $now->format('Y-m-d\TH:i:s'),
        'items' => $items,
    ];

    api_ensure_business_files();
    api_with_xml_lock(static fn() => api_orders_append($order));
    if ($order['mode'] === 'Tại quán' && $order['table'] !== '') {
        try {
            api_table_set_status($order['table'], 'busy');
        } catch (Throwable) {
            // Không có sơ đồ bàn thì vẫn chốt đơn bình thường.
        }
    }
    return $order;
}
