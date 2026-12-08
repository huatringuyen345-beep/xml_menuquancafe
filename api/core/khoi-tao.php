<?php
declare(strict_types=1);

define('API_DATABASE_DIRECTORY', dirname(__DIR__, 2) . '/data');
define('API_MENU_FILE', API_DATABASE_DIRECTORY . '/thuc-don.xml');
define('API_ORDERS_FILE', API_DATABASE_DIRECTORY . '/don-hang.xml');
define('API_USERS_FILE', API_DATABASE_DIRECTORY . '/nguoi-dung.xml');
define('API_TABLES_FILE', API_DATABASE_DIRECTORY . '/ban.xml');
define('API_OPTIONS_FILE', API_DATABASE_DIRECTORY . '/tuy-chon.xml');
define('API_COMBOS_FILE', API_DATABASE_DIRECTORY . '/combo.xml');
define('API_CUSTOMER_DIRECTORY', API_DATABASE_DIRECTORY . '/khach-hang');

// Khởi động phiên đăng nhập PHP an toàn bằng cookie HTTP-only.
if (session_status() !== PHP_SESSION_ACTIVE) {
    $savePath = session_save_path();
    if (empty($savePath) || !is_dir($savePath) || !is_writable($savePath)) {
        @session_save_path(sys_get_temp_dir());
    }
    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    @session_start();
}

// Ho tro PHP < 8.1: tu viet ham kiem tra mang dang danh sach (thay array_is_list).
function api_array_is_list(array $mang): bool
{
    return $mang === [] || array_keys($mang) === range(0, count($mang) - 1);
}

// Trả JSON kèm HTTP status rồi kết thúc request.
function api_respond(int $status, $value)
{
    // Bo moi output thua (warning/notice/khoang trang) de JSON luon sach.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($json === false) {
        $status = 500;
        $json = '{"error":"Không thể mã hóa dữ liệu JSON."}';
    }
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo $json;
    exit;
}

// Đọc JSON trong request body và kiểm tra giới hạn kích thước.
function api_read_json_payload(): array
{
    $length = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length > 100000) {
        throw new InvalidArgumentException('Dữ liệu gửi lên quá lớn.');
    }

    $body = file_get_contents('php://input');
    if ($body === false) {
        throw new InvalidArgumentException('Không thể đọc dữ liệu gửi lên.');
    }
    if (strlen($body) > 100000) {
        throw new InvalidArgumentException('Dữ liệu gửi lên quá lớn.');
    }

    try {
        $payload = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $loi) {
        throw new InvalidArgumentException('Dữ liệu gửi lên không phải JSON hợp lệ.');
    }
    if (!is_array($payload) || ($payload !== [] && api_array_is_list($payload))) {
        throw new InvalidArgumentException('Dữ liệu gửi lên không hợp lệ.');
    }
    return $payload;
}

// Mở và kiểm tra tính hợp lệ của một tệp XML.
function api_xml_document(string $path): SimpleXMLElement
{
    libxml_use_internal_errors(true);
    $document = simplexml_load_file($path, SimpleXMLElement::class, LIBXML_NONET);
    if ($document === false) {
        $errors = libxml_get_errors();
        $message = $errors ? trim($errors[0]->message) : 'Không thể đọc dữ liệu XML.';
        libxml_clear_errors();
        throw new RuntimeException($message);
    }
    libxml_clear_errors();
    return $document;
}

// Lấy nội dung một thẻ XML; dùng giá trị mặc định nếu thẻ không tồn tại.
function api_xml_text(SimpleXMLElement $element, string $field, string $default = ''): string
{
    return isset($element->{$field}) ? (string) $element->{$field} : $default;
}

// Định dạng XML UTF-8 và lưu qua tệp tạm để tránh ghi dữ liệu trực tiếp hỏng.
function api_save_xml(string $path, SimpleXMLElement $root): void
{
    $document = new DOMDocument('1.0', 'UTF-8');
    $document->preserveWhiteSpace = false;
    $document->formatOutput = true;
    if (!$document->loadXML($root->asXML(), LIBXML_NONET)) {
        throw new RuntimeException('Không thể tạo dữ liệu XML.');
    }

    $contents = $document->saveXML();
    if ($contents === false) {
        throw new RuntimeException('Không thể tạo dữ liệu XML.');
    }

    $temporaryPath = tempnam(dirname($path), '.xml-');
    if ($temporaryPath === false) {
        throw new RuntimeException('Không thể tạo tệp tạm để lưu XML.');
    }
    try {
        if (file_put_contents($temporaryPath, $contents, LOCK_EX) === false || !rename($temporaryPath, $path)) {
            throw new RuntimeException('Không thể lưu dữ liệu XML.');
        }
    } finally {
        if (is_file($temporaryPath)) {
            unlink($temporaryPath);
        }
    }
}

// Khóa thao tác ghi XML để tránh nhiều request ghi dữ liệu đồng thời.
function api_with_xml_lock(callable $operation)
{
    $lock = fopen(API_DATABASE_DIRECTORY . '/.xml.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException('Không thể khóa dữ liệu XML.');
    }
    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Không thể khóa dữ liệu XML.');
        }
        return $operation();
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
}

// Tạo don-hang.xml và nguoi-dung.xml mặc định nếu tệp chưa tồn tại.
function api_ensure_business_files(): void
{
    if (!is_file(API_ORDERS_FILE)
        && file_put_contents(API_ORDERS_FILE, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<orders />\n", LOCK_EX) === false
    ) {
        throw new RuntimeException('Không thể tạo tệp don-hang.xml.');
    }
    if (!is_file(API_USERS_FILE)) {
        $contents = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n"
            . "<users><user><username>admin</username><password>123456</password>"
            . "<role>Quản lý</role></user></users>\n";
        if (file_put_contents(API_USERS_FILE, $contents, LOCK_EX) === false) {
            throw new RuntimeException('Không thể tạo tệp nguoi-dung.xml.');
        }
    }
}

// Xác định phiên hiện tại có quyền quản trị hay không.
function api_is_admin(): bool
{
    $user = $_SESSION['admin_user'] ?? null;
    return is_array($user) && in_array($user['role'] ?? '', ['Quản lý', 'Nhân viên'], true);
}

// Chỉ cho phép quản lý và nhân viên dùng các route quản trị.
function api_require_admin(): array
{
    $user = $_SESSION['admin_user'] ?? null;
    if (!is_array($user)) {
        api_respond(401, ['error' => 'Vui lòng đăng nhập để sử dụng chức năng quản trị.']);
    }
    if (!api_is_admin()) {
        api_respond(403, ['error' => 'Tài khoản khách hàng không có quyền sử dụng chức năng quản trị.']);
    }
    return $user;
}
