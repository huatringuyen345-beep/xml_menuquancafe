<?php
declare(strict_types=1);

const API_MENU_STATUSES = ['available', 'sold_out', 'seasonal', 'hidden'];

function api_menu_item_status(SimpleXMLElement $element): string
{
    $status = api_xml_text($element, 'status');
    if ($status === '') {
        return api_xml_text($element, 'available', 'false') === 'true' ? 'available' : 'hidden';
    }
    if (!in_array($status, API_MENU_STATUSES, true)) {
        throw new RuntimeException('Thực đơn có món với trạng thái không hợp lệ.');
    }
    return $status;
}

function api_menu_status_is_orderable(string $status): bool
{
    return in_array($status, ['available', 'seasonal'], true);
}

// Ghi danh sách món đã cập nhật trở lại thuc-don.xml.
function api_menu_save(array $items): void
{
    $root = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><menu/>');
    foreach ($items as $item) {
        $element = $root->addChild('item');
        $element->addAttribute('id', (string) $item['id']);
        foreach (['name', 'category', 'price', 'description', 'ingredients', 'image', 'available', 'status'] as $field) {
            $value = $field === 'available' ? ($item[$field] ? 'true' : 'false') : (string) $item[$field];
            $element->addChild($field, htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        }
    }
    api_save_xml(API_MENU_FILE, $root);
}

// Kiểm tra dữ liệu món gửi lên và chuẩn hóa trước khi lưu.
function api_menu_validate_item(array $payload): array
{
    $name = $payload['name'] ?? '';
    $category = $payload['category'] ?? '';
    if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name)) > 100) {
        throw new InvalidArgumentException('Tên món phải có từ 1 đến 100 ký tự.');
    }
    if (!is_string($category) || trim($category) === '' || mb_strlen(trim($category)) > 50) {
        throw new InvalidArgumentException('Vui lòng chọn danh mục hợp lệ.');
    }
    $price = filter_var($payload['price'] ?? null, FILTER_VALIDATE_INT);
    if ($price === false || $price < 0) {
        throw new InvalidArgumentException('Giá phải là số nguyên không âm.');
    }

    $description = $payload['description'] ?? '';
    $ingredients = $payload['ingredients'] ?? '';
    $image = $payload['image'] ?? '';
    if (!is_string($description) || !is_string($ingredients) || !is_string($image)) {
        throw new InvalidArgumentException('Mô tả, nguyên liệu và đường dẫn hình ảnh phải là văn bản.');
    }
    if (isset($payload['available']) && !is_bool($payload['available'])) {
        throw new InvalidArgumentException('Trạng thái món không hợp lệ.');
    }
    $status = $payload['status'] ?? (($payload['available'] ?? true) ? 'available' : 'hidden');
    if (!is_string($status) || !in_array($status, API_MENU_STATUSES, true)) {
        throw new InvalidArgumentException('Vui lòng chọn trạng thái món hợp lệ.');
    }
    return [
        'name' => trim($name),
        'category' => trim($category),
        'price' => $price,
        'description' => mb_substr(trim($description), 0, 500),
        'ingredients' => mb_substr(trim($ingredients), 0, 500),
        'image' => mb_substr(trim($image), 0, 500),
        'available' => api_menu_status_is_orderable($status),
        'status' => $status,
    ];
}
