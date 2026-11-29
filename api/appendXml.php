<?php
declare(strict_types=1);

if (!defined('API_MENU_FILE')) {
    http_response_code(404);
    exit;
}

// Thêm món mới và tự cấp id; được route POST menu gọi.
function api_menu_create(array $payload): array
{
    $item = api_menu_validate_item($payload);
    return api_with_xml_lock(static function () use ($item): array {
        $items = api_menu_read();
        $item['id'] = max(array_column($items, 'id') ?: [0]) + 1;
        $items[] = $item;
        api_menu_save($items);
        return $item;
    });
}
