<?php
declare(strict_types=1);

if (!defined('API_COMBOS_FILE')) {
    http_response_code(404);
    exit;
}

function api_sua_combo(int $maCombo, array $duLieu): ?array
{
    $duLieuCombo = api_kiem_tra_combo($duLieu);
    return api_with_xml_lock(static function () use ($maCombo, $duLieuCombo): ?array {
        api_catalog_files_ensure();
        $goc = api_xml_document(API_COMBOS_FILE);
        foreach ($goc->combo as $phanTu) {
            if ((int) $phanTu['id'] === $maCombo) {
                $phanTu->name = htmlspecialchars($duLieuCombo['name'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $phanTu->description = htmlspecialchars($duLieuCombo['description'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $phanTu->price = (string) $duLieuCombo['price'];
                $phanTu->image = htmlspecialchars($duLieuCombo['image'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $phanTu->status = $duLieuCombo['status'];
                unset($phanTu->items);
                $nutDanhSachMon = $phanTu->addChild('items');
                foreach ($duLieuCombo['items'] as $mon) {
                    $nutMon = $nutDanhSachMon->addChild('item');
                    $nutMon->addAttribute('menu_id', (string) $mon['menu_id']);
                    $nutMon->addAttribute('quantity', (string) $mon['quantity']);
                }
                api_luu_combo($goc);
                return api_combos_read();
            }
        }
        return null;
    });
}
