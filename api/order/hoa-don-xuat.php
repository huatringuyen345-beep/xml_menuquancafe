<?php
declare(strict_types=1);

// Dựng tài liệu XML cho một hoặc nhiều hóa đơn; dùng cho nút "Xuất XML".
function api_orders_export_xml(array $orders): string
{
    $document = new DOMDocument('1.0', 'UTF-8');
    $document->formatOutput = true;

    // Thêm thẻ con chứa văn bản; createTextNode tự escape &, <, > nên an toàn với tên món/khách.
    $addText = static function (DOMElement $parent, string $name, $value) use ($document): void {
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
            $itemElement->setAttribute('kind', $item['kind']);
            $addText($itemElement, 'name', $item['name']);
            $addText($itemElement, 'base_price', $item['base_price']);
            $addText($itemElement, 'extras_price', $item['extras_price']);
            $addText($itemElement, 'price', $item['price']);
            $addText($itemElement, 'quantity', $item['quantity']);
            $addText($itemElement, 'amount', $amount);
            if ($item['choices'] !== [] || $item['note'] !== '') {
                $optionsElement = $document->createElement('options');
                $itemElement->appendChild($optionsElement);
                foreach ($item['choices'] as $choice) {
                    $choiceElement = $document->createElement('choice');
                    $choiceElement->setAttribute('group', $choice['group_name']);
                    $choiceElement->setAttribute('price', (string) $choice['price']);
                    $choiceElement->appendChild($document->createTextNode($choice['name']));
                    $optionsElement->appendChild($choiceElement);
                }
                if ($item['note'] !== '') {
                    $addText($optionsElement, 'note', $item['note']);
                }
            }
            if ($item['combo_items'] !== []) {
                $comboElement = $document->createElement('combo_items');
                $itemElement->appendChild($comboElement);
                foreach ($item['combo_items'] as $comboItem) {
                    $entry = $document->createElement('combo_item');
                    $entry->setAttribute('quantity', (string) $comboItem['quantity']);
                    $entry->appendChild($document->createTextNode($comboItem['name']));
                    $comboElement->appendChild($entry);
                }
            }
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
