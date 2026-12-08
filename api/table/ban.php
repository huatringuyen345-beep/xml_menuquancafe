<?php
declare(strict_types=1);

// Đọc danh sách bàn (vị trí, số ghế, trạng thái) từ ban.xml.
function api_tables_read(): array
{
    $root = api_xml_document(API_TABLES_FILE);
    $tables = [];
    foreach ($root->table as $table) {
        $seats = (int) api_xml_text($table, 'seats', '2');
        $tables[] = [
            'id' => (int) $table['id'],
            'name' => api_xml_text($table, 'name'),
            'zone' => api_xml_text($table, 'zone'),
            'seats' => $seats,
            'size' => api_table_size($table, $seats),
            'shape' => api_xml_text($table, 'shape', 'round'),
            'x' => (float) api_xml_text($table, 'x', '0'),
            'y' => (float) api_xml_text($table, 'y', '0'),
            'status' => api_xml_text($table, 'status', 'available'),
        ];
    }
    return $tables;
}

function api_table_size(SimpleXMLElement $table, int $seats): int
{
    $size = (int) api_xml_text($table, 'size', '0');
    if (in_array($size, [2, 4, 6, 12, 18], true)) {
        return $size;
    }
    if ($seats <= 2) {
        return 2;
    }
    if ($seats <= 4) {
        return 4;
    }
    if ($seats <= 6) {
        return 6;
    }
    return 12;
}

function api_table_size_width(int $size): float
{
    return [2 => 7, 4 => 9, 6 => 11, 12 => 13, 18 => 15][$size];
}

// Đổi trạng thái bàn theo id (số) hoặc theo tên (chuỗi): available | busy | reserved.
function api_table_set_status($key, string $status): ?array
{
    if (!in_array($status, ['available', 'busy', 'reserved'], true)) {
        throw new InvalidArgumentException('Trạng thái bàn không hợp lệ.');
    }
    return api_with_xml_lock(static function () use ($key, $status): ?array {
        $root = api_xml_document(API_TABLES_FILE);
        foreach ($root->table as $table) {
            $match = is_int($key) ? (int) $table['id'] === $key : api_xml_text($table, 'name') === $key;
            if ($match) {
                $table->status = $status;
                api_save_xml(API_TABLES_FILE, $root);
                return ['id' => (int) $table['id'], 'name' => api_xml_text($table, 'name'), 'status' => $status];
            }
        }
        return null;
    });
}

function api_table_validate_config(int $seats, int $size): void
{
    if ($seats < 1 || $seats > 18) {
        throw new InvalidArgumentException('Sức chứa bàn phải từ 1 đến 18 người.');
    }
    if (!in_array($size, [2, 4, 6, 12, 18], true)) {
        throw new InvalidArgumentException('Kích thước bàn không hợp lệ.');
    }
}

function api_table_update_config(int $id, int $seats, int $size): ?array
{
    api_table_validate_config($seats, $size);
    return api_with_xml_lock(static function () use ($id, $seats, $size): ?array {
        $root = api_xml_document(API_TABLES_FILE);
        foreach ($root->table as $table) {
            if ((int) $table['id'] === $id) {
                $table->seats = (string) $seats;
                $table->size = (string) $size;
                api_save_xml(API_TABLES_FILE, $root);
                return [
                    'id' => $id,
                    'name' => api_xml_text($table, 'name'),
                    'seats' => $seats,
                    'size' => $size,
                ];
            }
        }
        return null;
    });
}

function api_table_next_position(SimpleXMLElement $root, string $zone, int $size): array
{
    if ($zone === 'Sân thượng') {
        foreach ([16, 38] as $y) {
            foreach ([10, 30, 50, 70, 90] as $x) {
                if (api_table_position_is_available($root, $zone, $size, $x, $y)) {
                    return [$x, $y];
                }
            }
        }
        throw new InvalidArgumentException('Khu vực này không còn chỗ trống để thêm bàn.');
    }

    $minimumY = 55;
    $maximumY = 97;

    for ($y = $minimumY; $y <= $maximumY; $y += 4) {
        for ($x = 8; $x <= 92; $x += 4) {
            if (api_table_position_is_available($root, $zone, $size, $x, $y)) {
                return [$x, $y];
            }
        }
    }
    throw new InvalidArgumentException('Khu vực này không còn chỗ trống để thêm bàn.');
}

function api_table_position_is_available(SimpleXMLElement $root, string $zone, int $size, int $x, int $y): bool
{
    $newWidth = api_table_size_width($size);
    foreach ($root->table as $table) {
        if (api_xml_text($table, 'zone') !== $zone) {
            continue;
        }
        $existingSeats = (int) api_xml_text($table, 'seats', '2');
        $existingWidth = api_table_size_width(api_table_size($table, $existingSeats));
        $horizontalGap = ($newWidth + $existingWidth) / 2 + 1;
        $verticalGap = $horizontalGap * 1.6;
        if (abs($x - (float) api_xml_text($table, 'x', '0')) < $horizontalGap
            && abs($y - (float) api_xml_text($table, 'y', '0')) < $verticalGap
        ) {
            return false;
        }
    }
    return true;
}

function api_table_create(string $zone, int $seats, int $size): array
{
    api_table_validate_config($seats, $size);
    if (!in_array($zone, ['Sân thượng', 'Trong nhà'], true)) {
        throw new InvalidArgumentException('Khu vực bàn không hợp lệ.');
    }

    return api_with_xml_lock(static function () use ($zone, $seats, $size): array {
        $root = api_xml_document(API_TABLES_FILE);
        $id = 0;
        foreach ($root->table as $table) {
            $id = max($id, (int) $table['id']);
        }
        $id += 1;
        [$x, $y] = api_table_next_position($root, $zone, $size);

        $table = $root->addChild('table');
        $table->addAttribute('id', (string) $id);
        $table->addChild('name', 'Bàn ' . str_pad((string) $id, 2, '0', STR_PAD_LEFT));
        $table->addChild('zone', htmlspecialchars($zone, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        $table->addChild('seats', (string) $seats);
        $table->addChild('size', (string) $size);
        $table->addChild('shape', $size <= 6 ? 'round' : 'square');
        $table->addChild('x', (string) $x);
        $table->addChild('y', (string) $y);
        $table->addChild('status', 'available');
        api_save_xml(API_TABLES_FILE, $root);

        return [
            'id' => $id,
            'name' => api_xml_text($table, 'name'),
            'zone' => $zone,
            'seats' => $seats,
            'size' => $size,
            'shape' => api_xml_text($table, 'shape'),
            'x' => (float) $x,
            'y' => (float) $y,
            'status' => 'available',
        ];
    });
}

function api_table_delete(int $id): bool
{
    return api_with_xml_lock(static function () use ($id): bool {
        $root = api_xml_document(API_TABLES_FILE);
        foreach ($root->table as $table) {
            if ((int) $table['id'] !== $id) {
                continue;
            }
            if (api_xml_text($table, 'status', 'available') !== 'available') {
                throw new InvalidArgumentException('Chỉ xóa được bàn đang trống.');
            }
            $node = dom_import_simplexml($table);
            if ($node === false || $node->parentNode === null) {
                throw new RuntimeException('Không thể xóa bàn khỏi dữ liệu XML.');
            }
            $node->parentNode->removeChild($node);
            api_save_xml(API_TABLES_FILE, $root);
            return true;
        }
        return false;
    });
}
