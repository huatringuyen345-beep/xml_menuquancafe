<?php
declare(strict_types=1);

// Đọc danh sách bàn (vị trí, số ghế, trạng thái) từ ban.xml.
function api_tables_read(): array
{
    $root = api_xml_document(API_TABLES_FILE);
    $tables = [];
    foreach ($root->table as $table) {
        $tables[] = [
            'id' => (int) $table['id'],
            'name' => api_xml_text($table, 'name'),
            'zone' => api_xml_text($table, 'zone'),
            'seats' => (int) api_xml_text($table, 'seats', '2'),
            'shape' => api_xml_text($table, 'shape', 'round'),
            'x' => (float) api_xml_text($table, 'x', '0'),
            'y' => (float) api_xml_text($table, 'y', '0'),
            'status' => api_xml_text($table, 'status', 'available'),
        ];
    }
    return $tables;
}

// Đổi trạng thái bàn theo id (số) hoặc theo tên (chuỗi): available | busy | reserved.
function api_table_set_status(int|string $key, string $status): ?array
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
