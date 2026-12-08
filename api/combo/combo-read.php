<?php
declare(strict_types=1);

if (!defined('API_COMBOS_FILE')) {
    http_response_code(404);
    exit;
}

// Doc danh sach combo va tinh gia le, tien tiet kiem va tinh trang co the dat.
function api_combos_read(?array $menuItems = null): array
{
    api_catalog_files_ensure();
    if (!is_file(API_COMBOS_FILE)) {
        return [];
    }
    $menuItems = $menuItems ?? api_menu_read();
    $menuById = [];
    foreach ($menuItems as $menuItem) {
        $menuById[$menuItem['id']] = $menuItem;
    }

    $root = api_xml_document(API_COMBOS_FILE);
    $combos = [];
    foreach ($root->combo as $element) {
        $items = [];
        $originalPrice = 0;
        $orderable = api_xml_text($element, 'status', 'available') === 'available';
        $cover = '';
        foreach ($element->items->item ?? [] as $entry) {
            $menuId = (int) $entry['menu_id'];
            $quantity = max(1, min(20, (int) $entry['quantity']));
            if (!isset($menuById[$menuId])) {
                $orderable = false;
                continue;
            }
            $menuItem = $menuById[$menuId];
            if (!api_menu_status_is_orderable($menuItem['status'])) {
                $orderable = false;
            }
            if ($cover === '') {
                $cover = $menuItem['image'];
            }
            $originalPrice += $menuItem['price'] * $quantity;
            $items[] = [
                'menu_id' => $menuId,
                'name' => $menuItem['name'],
                'quantity' => $quantity,
                'price' => $menuItem['price'],
            ];
        }
        if ($items === []) {
            continue;
        }
        $price = max(0, (int) api_xml_text($element, 'price', '0'));
        $image = trim(api_xml_text($element, 'image'));
        $combos[] = [
            'id' => (int) $element['id'],
            'name' => api_xml_text($element, 'name'),
            'description' => api_xml_text($element, 'description'),
            'price' => $price,
            'image' => $image !== '' ? $image : $cover,
            'status' => api_xml_text($element, 'status', 'available'),
            'items' => $items,
            'original_price' => $originalPrice,
            'saving' => max(0, $originalPrice - $price),
            'orderable' => $orderable,
        ];
    }
    return $combos;
}
