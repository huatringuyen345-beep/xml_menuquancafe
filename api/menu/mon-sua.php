<?php
declare(strict_types=1);

if (!defined('API_MENU_FILE')) {
    http_response_code(404);
    exit;
}

// Cập nhật món theo mã cho route PUT /menu/{id}.
function api_sua_mon(int $maMon, array $duLieu): ?array
{
    $mon = api_menu_validate_item($duLieu);
    return api_with_xml_lock(static function () use ($mon, $maMon): ?array {
        $danhSachMon = api_menu_read();
        foreach ($danhSachMon as $chiSo => $monHienTai) {
            if ($monHienTai['id'] === $maMon) {
                $mon['id'] = $maMon;
                $danhSachMon[$chiSo] = $mon;
                api_menu_save($danhSachMon);
                return $mon;
            }
        }
        return null;
    });
}
