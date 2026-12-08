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
            $choices = [];
            foreach ($item->choices->choice ?? [] as $choice) {
                $choices[] = [
                    'group' => (string) $choice['group'],
                    'group_name' => (string) $choice['group_name'],
                    'id' => (string) $choice['id'],
                    'name' => api_xml_text($choice, 'name'),
                    'price' => (int) api_xml_text($choice, 'price', '0'),
                ];
            }
            $comboItems = [];
            foreach ($item->combo_items->combo_item ?? [] as $comboItem) {
                $comboItems[] = [
                    'name' => api_xml_text($comboItem, 'name'),
                    'quantity' => (int) api_xml_text($comboItem, 'quantity', '1'),
                ];
            }
            $price = (int) api_xml_text($item, 'price', '0');
            $items[] = [
                'id' => (int) api_xml_text($item, 'id', '0'),
                'kind' => api_xml_text($item, 'kind', 'item'),
                'name' => api_xml_text($item, 'name'),
                'price' => $price,
                'base_price' => (int) api_xml_text($item, 'base_price', (string) $price),
                'extras_price' => (int) api_xml_text($item, 'extras_price', '0'),
                'quantity' => (int) api_xml_text($item, 'quantity', '1'),
                'note' => api_xml_text($item, 'note'),
                'choices' => $choices,
                'combo_items' => $comboItems,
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
        foreach (['id', 'kind', 'name', 'price', 'base_price', 'extras_price', 'quantity', 'note'] as $field) {
            $itemElement->addChild($field, htmlspecialchars((string) ($item[$field] ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        }
        // Lựa chọn của khách (nóng/đá, đường, topping, đồ ăn kèm) được lưu ngay trong hóa đơn XML.
        if (!empty($item['choices'])) {
            $choicesElement = $itemElement->addChild('choices');
            foreach ($item['choices'] as $choice) {
                $choiceElement = $choicesElement->addChild('choice');
                $choiceElement->addAttribute('group', (string) $choice['group']);
                $choiceElement->addAttribute('group_name', (string) $choice['group_name']);
                $choiceElement->addAttribute('id', (string) $choice['id']);
                foreach (['name', 'price'] as $field) {
                    $choiceElement->addChild($field, htmlspecialchars((string) $choice[$field], ENT_XML1 | ENT_QUOTES, 'UTF-8'));
                }
            }
        }
        if (!empty($item['combo_items'])) {
            $comboElement = $itemElement->addChild('combo_items');
            foreach ($item['combo_items'] as $comboItem) {
                $entry = $comboElement->addChild('combo_item');
                foreach (['name', 'quantity'] as $field) {
                    $entry->addChild($field, htmlspecialchars((string) $comboItem[$field], ENT_XML1 | ENT_QUOTES, 'UTF-8'));
                }
            }
        }
    }
    api_save_xml(API_ORDERS_FILE, $root);
}
