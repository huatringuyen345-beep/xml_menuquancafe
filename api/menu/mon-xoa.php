<?php
declare(strict_types=1);

if (!defined('API_MENU_FILE')) {
    http_response_code(404);
    exit;
}

// Xóa món theo mã cho route DELETE /menu/{id}.
function api_xoa_mon(int $maMon): bool
{
    return api_with_xml_lock(static function () use ($maMon): bool {
        $danhSachMon = api_menu_read();
        $monConLai = array_values(array_filter($danhSachMon, static function (array $mon) use ($maMon): bool {
            return $mon['id'] !== $maMon;
        }));
        if (count($monConLai) === count($danhSachMon)) {
            return false;
        }
        api_menu_save($monConLai);
        return true;
    });
}
