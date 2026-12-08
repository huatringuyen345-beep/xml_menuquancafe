<?php
declare(strict_types=1);

if (!defined('API_COMBOS_FILE')) {
    http_response_code(404);
    exit;
}

function api_xoa_combo(int $maCombo): bool
{
    return api_with_xml_lock(static function () use ($maCombo): bool {
        api_catalog_files_ensure();
        $goc = api_xml_document(API_COMBOS_FILE);
        $daTimThay = false;
        foreach ($goc->combo as $phanTu) {
            if ((int) $phanTu['id'] === $maCombo) {
                $nutDom = dom_import_simplexml($phanTu);
                $nutDom->parentNode->removeChild($nutDom);
                $daTimThay = true;
                break;
            }
        }
        if ($daTimThay) {
            api_luu_combo($goc);
        }
        return $daTimThay;
    });
}
