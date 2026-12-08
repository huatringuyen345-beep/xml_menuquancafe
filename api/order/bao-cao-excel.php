<?php
declare(strict_types=1);

// Xuat bao cao theo dinh dang SpreadsheetML cua Microsoft Excel (XML co the mo truc tiep trong Excel).
function api_report_export_excel(array $orders, array $report): string
{
    $escape = static function ($value): string {
        return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    };
    $row = static function (array $cells, string $style = '') use ($escape): string {
        $html = '<Row';
        if ($style !== '') {
            $html .= ' ss:StyleID="' . $style . '"';
        }
        $html .= '>';
        foreach ($cells as $cell) {
            $value = $escape($cell['value'] ?? '');
            $type = $cell['type'] ?? 'String';
            $html .= '<Cell><Data ss:Type="' . $escape($type) . '">' . $value . '</Data></Cell>';
        }
        return $html . '</Row>';
    };

    $xml = [
        '<?xml version="1.0" encoding="UTF-8"?>',
        '<?mso-application progid="Excel.Sheet"?>',
        '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"',
        ' xmlns:o="urn:schemas-microsoft-com:office:office"',
        ' xmlns:x="urn:schemas-microsoft-com:office:excel"',
        ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">',
        '<Styles>',
        '<Style ss:ID="Section"><Font ss:Bold="1" ss:Size="13"/><Interior ss:Color="#B6D7A8" ss:Pattern="Solid"/></Style>',
        '<Style ss:ID="Header"><Font ss:Bold="1"/><Interior ss:Color="#D9EAD3" ss:Pattern="Solid"/></Style>',
        '<Style ss:ID="Money"><NumberFormat ss:Format="#,##0&quot; ₫&quot;"/></Style>',
        '</Styles>',
        '<Worksheet ss:Name="Bao cao tong hop"><Table>',
    ];

    $xml[] = $row([['value' => 'TONG HOP']], 'Section');
    $xml[] = $row([['value' => 'Chi so'], ['value' => 'Gia tri']], 'Header');
    $summaryRows = [
        'Doanh thu' => $report['revenue'],
        'So hoa don' => $report['orders'],
        'Giam gia' => $report['discount'],
        'So mon da ban' => $report['quantity'],
        'Gia tri trung binh/hoa don' => $report['average_order'],
        'Doanh thu hom nay' => $report['today_revenue'],
        'Hoa don hom nay' => $report['today_orders'],
        'Khach khac nhau' => $report['customers'],
        'Khach hom nay' => $report['today_customers'],
    ];
    foreach ($summaryRows as $label => $value) {
        $style = strpos((string) $label, 'Doanh thu') !== false
            || strpos((string) $label, 'Giam gia') !== false
            || strpos((string) $label, 'Gia tri trung binh') !== false
            ? 'Money'
            : '';
        $xml[] = $row([
            ['value' => $label],
            ['value' => $value, 'type' => 'Number'],
        ], $style);
    }

    $sanPhamDaBan = [];
    foreach ($orders as $order) {
        foreach ($order['items'] as $item) {
            $tenMon = (string) $item['name'];
            $sanPhamDaBan[$tenMon] = ($sanPhamDaBan[$tenMon] ?? 0) + (int) $item['quantity'];
        }
    }
    arsort($sanPhamDaBan, SORT_NUMERIC);
    $xml[] = '<Row/>';
    $xml[] = $row([['value' => 'MON DA BAN']], 'Section');
    $xml[] = $row([['value' => 'Mon'], ['value' => 'So luong']], 'Header');
    foreach ($sanPhamDaBan as $tenMon => $soLuong) {
        $xml[] = $row([
            ['value' => $tenMon],
            ['value' => $soLuong, 'type' => 'Number'],
        ]);
    }

    $xml[] = '<Row/>';
    $xml[] = $row([['value' => 'HOA DON']], 'Section');
    $xml[] = $row([
        ['value' => 'Ma hoa don'],
        ['value' => 'Ngay gio'],
        ['value' => 'Ban/Kenh'],
        ['value' => 'Khach'],
        ['value' => 'Nhan vien'],
        ['value' => 'Thanh toan'],
        ['value' => 'Tong tien'],
    ], 'Header');
    foreach ($orders as $order) {
        $xml[] = $row([
            ['value' => $order['id']],
            ['value' => $order['created_at']],
            ['value' => $order['table'] ?: $order['mode']],
            ['value' => $order['customer']],
            ['value' => $order['employee']],
            ['value' => $order['payment']],
            ['value' => $order['total'], 'type' => 'Number'],
        ], 'Money');
    }

    $doanhSoNhanVien = [];
    $doanhThuTheoNgay = [];
    foreach ($orders as $order) {
        $tenNhanVien = trim($order['employee']) ?: 'Chưa ghi nhận';
        if (!isset($doanhSoNhanVien[$tenNhanVien])) {
            $doanhSoNhanVien[$tenNhanVien] = ['orders' => 0, 'revenue' => 0];
        }
        $doanhSoNhanVien[$tenNhanVien]['orders']++;
        $doanhSoNhanVien[$tenNhanVien]['revenue'] += $order['total'];

        $ngay = substr((string) $order['created_at'], 0, 10);
        if ($ngay !== '') {
            $doanhThuTheoNgay[$ngay] = ($doanhThuTheoNgay[$ngay] ?? 0) + $order['total'];
        }
    }

    $xml[] = '<Row/>';
    $xml[] = $row([['value' => 'DOANH SO NHAN VIEN']], 'Section');
    $xml[] = $row([
        ['value' => 'Nhan vien'],
        ['value' => 'So hoa don'],
        ['value' => 'Doanh thu'],
    ], 'Header');
    foreach ($doanhSoNhanVien as $tenNhanVien => $thongKe) {
        $xml[] = $row([
            ['value' => $tenNhanVien],
            ['value' => $thongKe['orders'], 'type' => 'Number'],
            ['value' => $thongKe['revenue'], 'type' => 'Number'],
        ], 'Money');
    }

    $xml[] = '<Row/>';
    $xml[] = $row([['value' => 'PHUONG THUC THANH TOAN']], 'Section');
    $xml[] = $row([['value' => 'Phuong thuc'], ['value' => 'Doanh thu']], 'Header');
    foreach ((array) $report['payments'] as $phuongThuc => $doanhThu) {
        $xml[] = $row([
            ['value' => $phuongThuc],
            ['value' => $doanhThu, 'type' => 'Number'],
        ], 'Money');
    }

    $khachHang = [];
    foreach ($orders as $order) {
        $tenKhach = trim((string) $order['customer']);
        if ($tenKhach === '') {
            continue;
        }
        $khoa = mb_strtolower($tenKhach, 'UTF-8');
        if (!isset($khachHang[$khoa])) {
            $khachHang[$khoa] = [
                'username' => $tenKhach,
                'points' => 0,
                'lifetime_spent' => 0,
                'order_count' => 0,
            ];
        }
        $khachHang[$khoa]['lifetime_spent'] += (int) $order['total'];
        $khachHang[$khoa]['order_count']++;
    }

    if (defined('API_USERS_FILE') && is_file(API_USERS_FILE)) {
        $users = api_xml_document(API_USERS_FILE);
        foreach ($users->user as $user) {
            if (api_xml_text($user, 'role') !== 'Khách hàng') {
                continue;
            }
            $username = trim(api_xml_text($user, 'username'));
            if ($username === '') {
                continue;
            }
            $khoa = mb_strtolower($username, 'UTF-8');
            if (!isset($khachHang[$khoa])) {
                $khachHang[$khoa] = [
                    'username' => $username,
                    'points' => 0,
                    'lifetime_spent' => 0,
                    'order_count' => 0,
                ];
            }
        }
    }

    $customerDirectory = API_CUSTOMER_DIRECTORY;
    if (is_dir($customerDirectory)) {
        foreach (glob($customerDirectory . '/*.xml') ?: [] as $profilePath) {
            $profile = api_xml_document($profilePath);
            $username = trim((string) $profile['username']);
            if ($username === '') {
                continue;
            }
            $khoa = mb_strtolower($username, 'UTF-8');
            $khachHang[$khoa] = [
                'username' => $username,
                'points' => (int) api_xml_text($profile, 'points', '0'),
                'lifetime_spent' => (int) api_xml_text($profile, 'lifetime_spent', '0'),
                'order_count' => (int) api_xml_text($profile, 'order_count', '0'),
            ];
        }
    }
    ksort($khachHang, SORT_STRING);

    $xml[] = '<Row/>';
    $xml[] = $row([['value' => 'DANH SACH KHACH HANG']], 'Section');
    $xml[] = $row([
        ['value' => 'Ten tai khoan/khach'],
        ['value' => 'Diem'],
        ['value' => 'Tong chi tieu'],
        ['value' => 'So don'],
    ], 'Header');
    foreach ($khachHang as $khach) {
        $xml[] = $row([
            ['value' => $khach['username']],
            ['value' => $khach['points'], 'type' => 'Number'],
            ['value' => $khach['lifetime_spent'], 'type' => 'Number'],
            ['value' => $khach['order_count'], 'type' => 'Number'],
        ]);
    }

    ksort($doanhThuTheoNgay, SORT_STRING);
    $xml[] = '<Row/>';
    $xml[] = $row([['value' => 'DOANH THU THEO NGAY']], 'Section');
    $xml[] = $row([['value' => 'Ngay'], ['value' => 'Doanh thu']], 'Header');
    foreach ($doanhThuTheoNgay as $ngay => $doanhThu) {
        $xml[] = $row([
            ['value' => $ngay],
            ['value' => $doanhThu, 'type' => 'Number'],
        ], 'Money');
    }

    $xml[] = '</Table></Worksheet></Workbook>';
    return implode("\n", $xml);
}
