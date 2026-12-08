<?php
declare(strict_types=1);

// Dung chung mot bao cao tong hop XML gom chi so, doanh thu, top mon va diem khach hang.
function api_report_export_xml(array $orders, array $report): string
{
    $document = new DOMDocument('1.0', 'UTF-8');
    $document->formatOutput = true;
    $root = $document->createElement('business_report');
    $root->setAttribute('exported_at', (new DateTimeImmutable())->format('Y-m-d\TH:i:s'));
    $document->appendChild($root);

    $addText = static function (DOMElement $parent, string $name, $value) use ($document): void {
        $child = $document->createElement($name);
        $child->appendChild($document->createTextNode((string) $value));
        $parent->appendChild($child);
    };

    $summary = $document->createElement('summary');
    $root->appendChild($summary);
    foreach (
        [
            'revenue', 'orders', 'discount', 'quantity', 'average_order',
            'today_revenue', 'today_orders', 'customers', 'today_customers',
        ] as $field
    ) {
        $addText($summary, $field, $report[$field] ?? 0);
    }

    $daily = $document->createElement('daily_revenue');
    $root->appendChild($daily);
    foreach ($report['daily'] as $day) {
        $entry = $document->createElement('day');
        $entry->setAttribute('date', $day['date']);
        $entry->setAttribute('revenue', (string) $day['revenue']);
        $daily->appendChild($entry);
    }

    $topProducts = $document->createElement('top_products');
    $root->appendChild($topProducts);
    foreach ($report['top_products'] as $product) {
        $entry = $document->createElement('product');
        $entry->setAttribute('quantity', (string) $product['quantity']);
        $entry->appendChild($document->createTextNode($product['name']));
        $topProducts->appendChild($entry);
    }

    $payments = $document->createElement('payments');
    $root->appendChild($payments);
    foreach ((array) $report['payments'] as $name => $amount) {
        $entry = $document->createElement('payment');
        $entry->setAttribute('method', (string) $name);
        $entry->setAttribute('amount', (string) $amount);
        $payments->appendChild($entry);
    }

    $customers = $document->createElement('customers');
    $root->appendChild($customers);
    $customerDirectory = API_CUSTOMER_DIRECTORY;
    if (is_dir($customerDirectory)) {
        foreach (glob($customerDirectory . '/*.xml') ?: [] as $profilePath) {
            $profile = api_xml_document($profilePath);
            $entry = $document->createElement('customer');
            $entry->setAttribute('username', (string) $profile['username']);
            $addText($entry, 'points', api_xml_text($profile, 'points', '0'));
            $addText($entry, 'lifetime_spent', api_xml_text($profile, 'lifetime_spent', '0'));
            $addText($entry, 'order_count', api_xml_text($profile, 'order_count', '0'));
            $customers->appendChild($entry);
        }
    }

    $invoices = $document->createElement('invoices');
    $invoices->setAttribute('count', (string) count($orders));
    $root->appendChild($invoices);
    foreach ($orders as $order) {
        $entry = $document->createElement('invoice');
        $entry->setAttribute('id', $order['id']);
        $entry->setAttribute('total', (string) $order['total']);
        $entry->setAttribute('created_at', $order['created_at']);
        $invoices->appendChild($entry);
    }

    $xml = $document->saveXML();
    if ($xml === false) {
        throw new RuntimeException('Không thể tạo tệp XML báo cáo.');
    }
    return $xml;
}
