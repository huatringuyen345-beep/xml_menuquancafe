<?php
declare(strict_types=1);

if (!defined('API_MENU_FILE')) {
    http_response_code(404);
    exit;
}

// Cập nhật món theo id; được route PUT menu/{id} gọi.
function api_menu_update(int $itemId, array $payload): ?array
{
    $item = api_menu_validate_item($payload);
    return api_with_xml_lock(static function () use ($item, $itemId): ?array {
        $items = api_menu_read();
        foreach ($items as $index => $current) {
            if ($current['id'] === $itemId) {
                $item['id'] = $itemId;
                $items[$index] = $item;
                api_menu_save($items);
                return $item;
            }
        }
        return null;
    });
}
