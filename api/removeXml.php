<?php
declare(strict_types=1);

if (!defined('API_MENU_FILE')) {
    http_response_code(404);
    exit;
}

// Xóa món theo id; được route DELETE menu/{id} gọi.
function api_menu_delete(int $itemId): bool
{
    return api_with_xml_lock(static function () use ($itemId): bool {
        $items = api_menu_read();
        $remaining = array_values(array_filter($items, static fn(array $item): bool => $item['id'] !== $itemId));
        if (count($remaining) === count($items)) {
            return false;
        }
        api_menu_save($remaining);
        return true;
    });
}
