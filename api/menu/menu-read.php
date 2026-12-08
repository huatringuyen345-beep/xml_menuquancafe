<?php
declare(strict_types=1);

if (!defined('API_MENU_FILE')) {
    http_response_code(404);
    exit;
}

// DOC DU LIEU: đọc danh sách món từ XML cho route GET /menu.
function api_menu_read(): array
{
    $root = api_xml_document(API_MENU_FILE);
    if ($root->getName() !== 'menu') {
        throw new RuntimeException('Tệp thuc-don.xml không đúng định dạng menu.');
    }

    $items = [];
    foreach ($root->item as $element) {
        $status = api_menu_item_status($element);
        $items[] = [
            'id' => (int) $element['id'],
            'name' => api_xml_text($element, 'name'),
            'category' => api_xml_text($element, 'category'),
            'price' => (int) api_xml_text($element, 'price', '0'),
            'description' => api_xml_text($element, 'description'),
            'ingredients' => api_xml_text($element, 'ingredients'),
            'image' => api_xml_text($element, 'image'),
            'available' => api_menu_status_is_orderable($status),
            'status' => $status,
        ];
    }
    return $items;
}
