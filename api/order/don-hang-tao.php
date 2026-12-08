<?php
declare(strict_types=1);

// Kiểm tra dữ liệu giỏ hàng, tính giảm giá/thuế/tổng tiền và lưu hóa đơn.
function api_order_create(array $payload): array
{
    $items = $payload['items'] ?? [];
    if (!is_array($items) || !api_array_is_list($items) || $items === []) {
        throw new InvalidArgumentException('Đơn hàng phải có ít nhất một món.');
    }

    // Giá, tên món và tiền topping/đồ ăn kèm được tính lại từ XML ở máy chủ.
    $menuById = [];
    $menuItems = api_menu_read();
    foreach ($menuItems as $menuItem) {
        $menuById[$menuItem['id']] = $menuItem;
    }
    $combosById = [];
    foreach (api_combos_read($menuItems) as $combo) {
        $combosById[$combo['id']] = $combo;
    }
    $groups = api_options_read();

    $subtotal = 0;
    foreach ($items as $index => $line) {
        $items[$index] = api_order_resolve_line($line, $menuById, $combosById, $groups);
        $subtotal += $items[$index]['price'] * $items[$index]['quantity'];
    }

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
    api_with_xml_lock(static function () use ($order) {
        api_orders_append($order);
        api_customer_profile_append_order($order);
    });
    if ($order['mode'] === 'Tại quán' && $order['table'] !== '') {
        try {
            api_table_set_status($order['table'], 'busy');
        } catch (Throwable $loi) {
            // Không có sơ đồ bàn thì vẫn chốt đơn bình thường.
        }
    }
    return $order;
}
