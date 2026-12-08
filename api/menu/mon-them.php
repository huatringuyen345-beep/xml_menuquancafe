<?php
declare(strict_types=1);

if (!defined('API_MENU_FILE')) {
    http_response_code(404);
    exit;
}

// Thêm món mới và tự cấp mã cho route POST /menu.
function api_them_mon(array $duLieu): array
{
    $mon = api_menu_validate_item($duLieu);
    return api_with_xml_lock(static function () use ($mon): array {
        $danhSachMon = api_menu_read();
        $mon['id'] = max(array_column($danhSachMon, 'id') ?: [0]) + 1;
        $danhSachMon[] = $mon;
        api_menu_save($danhSachMon);
        return $mon;
    });
}
