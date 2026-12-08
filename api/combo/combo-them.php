<?php
declare(strict_types=1);

if (!defined('API_COMBOS_FILE')) {
    http_response_code(404);
    exit;
}

function api_kiem_tra_combo(array $duLieu): array
{
    $ten = $duLieu['name'] ?? '';
    $moTa = $duLieu['description'] ?? '';
    $anh = $duLieu['image'] ?? '';
    $trangThai = $duLieu['status'] ?? 'available';
    $gia = filter_var($duLieu['price'] ?? null, FILTER_VALIDATE_INT);
    $cacMon = $duLieu['items'] ?? null;

    if (!is_string($ten) || trim($ten) === '' || mb_strlen(trim($ten)) > 100) {
        throw new InvalidArgumentException('Tên combo phải có từ 1 đến 100 ký tự.');
    }
    if (!is_string($moTa) || mb_strlen($moTa) > 500) {
        throw new InvalidArgumentException('Mô tả combo tối đa 500 ký tự.');
    }
    if (!is_string($anh) || mb_strlen($anh) > 500) {
        throw new InvalidArgumentException('Đường dẫn ảnh combo không hợp lệ.');
    }
    if ($gia === false || $gia < 0) {
        throw new InvalidArgumentException('Giá combo phải là số nguyên không âm.');
    }
    if (!in_array($trangThai, ['available', 'hidden'], true)) {
        throw new InvalidArgumentException('Trạng thái combo không hợp lệ.');
    }
    if (!is_array($cacMon) || !api_array_is_list($cacMon) || $cacMon === []) {
        throw new InvalidArgumentException('Combo phải có ít nhất một món.');
    }

    $monTheoMa = [];
    foreach (api_menu_read() as $mon) {
        $monTheoMa[$mon['id']] = $mon;
    }

    $cacMonDaChuanHoa = [];
    foreach ($cacMon as $mon) {
        if (!is_array($mon) || !is_int($mon['menu_id'] ?? null) || !is_int($mon['quantity'] ?? null)) {
            throw new InvalidArgumentException('Thông tin món trong combo không hợp lệ.');
        }
        $maMon = $mon['menu_id'];
        $soLuong = $mon['quantity'];
        if (!isset($monTheoMa[$maMon])) {
            throw new InvalidArgumentException('Món thành phần của combo không tồn tại.');
        }
        if ($soLuong < 1 || $soLuong > 20) {
            throw new InvalidArgumentException('Số lượng món trong combo phải từ 1 đến 20.');
        }
        $cacMonDaChuanHoa[] = ['menu_id' => $maMon, 'quantity' => $soLuong];
    }

    return [
        'name' => trim($ten),
        'description' => trim($moTa),
        'price' => $gia,
        'image' => trim($anh),
        'status' => $trangThai,
        'items' => $cacMonDaChuanHoa,
    ];
}

function api_luu_combo(SimpleXMLElement $goc): void
{
    api_save_xml(API_COMBOS_FILE, $goc);
}

function api_them_combo(array $duLieu): array
{
    $duLieuCombo = api_kiem_tra_combo($duLieu);
    return api_with_xml_lock(static function () use ($duLieuCombo): array {
        api_catalog_files_ensure();
        $goc = api_xml_document(API_COMBOS_FILE);
        $maLonNhat = 0;
        foreach ($goc->combo as $phanTu) {
            $maLonNhat = max($maLonNhat, (int) $phanTu['id']);
        }
        $maCombo = $maLonNhat + 1;
        $phanTu = $goc->addChild('combo');
        $phanTu->addAttribute('id', (string) $maCombo);
        foreach (['name', 'description', 'price', 'image', 'status'] as $field) {
            $phanTu->addChild($field, htmlspecialchars((string) $duLieuCombo[$field], ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        }
        $nutDanhSachMon = $phanTu->addChild('items');
        foreach ($duLieuCombo['items'] as $mon) {
            $nutMon = $nutDanhSachMon->addChild('item');
            $nutMon->addAttribute('menu_id', (string) $mon['menu_id']);
            $nutMon->addAttribute('quantity', (string) $mon['quantity']);
        }
        api_luu_combo($goc);
        return api_combos_read();
    });
}
