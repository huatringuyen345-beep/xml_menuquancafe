<?php
declare(strict_types=1);

// Khong in loi PHP ra man hinh (se lam hong JSON); gom output vao bo dem.
ini_set('display_errors', '0');
ob_start();

require __DIR__ . '/core/khoi-tao.php';
require __DIR__ . '/menu/thuc-don.php';
require __DIR__ . '/catalog/tuy-chon.php';
require __DIR__ . '/combo/combo-read.php';
require __DIR__ . '/combo/combo-them.php';
require __DIR__ . '/combo/combo-sua.php';
require __DIR__ . '/combo/combo-xoa.php';
require __DIR__ . '/menu/menu-read.php';
require __DIR__ . '/menu/mon-them.php';
require __DIR__ . '/menu/mon-sua.php';
require __DIR__ . '/menu/mon-xoa.php';
require __DIR__ . '/menu/hinh-anh.php';
require __DIR__ . '/order/don-hang.php';
require __DIR__ . '/customer/nguoi-dung.php';
require __DIR__ . '/table/ban.php';

// Điểm điều phối API: nhận route và HTTP method để gọi đúng hàm xử lý.
try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $route = trim((string) ($_GET['route'] ?? ''), '/');

    if ($method === 'GET') {
        if ($route === 'session') {
            $user = $_SESSION['admin_user'] ?? null;
            api_respond(200, ['authenticated' => is_array($user), 'user' => $user]);
        }
        if ($route === 'export') {
            api_require_admin();
            $contents = file_get_contents(API_MENU_FILE);
            if ($contents === false) {
                throw new RuntimeException('Không thể đọc dữ liệu menu XML.');
            }
            header('Content-Type: application/xml; charset=utf-8');
            header('Content-Disposition: attachment; filename="menu.xml"');
            echo $contents;
            exit;
        }
        if ($route === 'orders-export') {
            api_require_admin();
            api_ensure_business_files();
            $orders = api_orders_read();
            $orderId = null;
            if (array_key_exists('id', $_GET)) {
                if (!is_string($_GET['id']) || preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $_GET['id']) !== 1) {
                    api_respond(400, ['error' => 'Mã hóa đơn không hợp lệ.']);
                }
                $orderId = $_GET['id'];
                $orders = array_values(array_filter(
                    $orders,
                    static function (array $order) use ($orderId): bool {
                        return $order['id'] === $orderId;
                    }
                ));
                if ($orders === []) {
                    api_respond(404, ['error' => 'Không tìm thấy hóa đơn cần xuất.']);
                }
            }

            // Dựng XML trước khi gửi header để nếu lỗi thì vẫn trả được JSON báo lỗi.
            $xml = api_orders_export_xml($orders);
            $filename = $orderId === null ? 'hoa-don-coffee-house.xml' : "hoa-don-{$orderId}.xml";
            header('Content-Type: application/xml; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            echo $xml;
            exit;
        }
        if ($route === 'report-export') {
            api_require_admin();
            api_ensure_business_files();
            $orders = api_orders_read();
            $xml = api_report_export_xml($orders, api_orders_report($orders));
            header('Content-Type: application/xml; charset=utf-8');
            header('Content-Disposition: attachment; filename="bao-cao-coffee-house.xml"');
            echo $xml;
            exit;
        }
        if ($route === 'report-excel') {
            api_require_admin();
            api_ensure_business_files();
            $orders = api_orders_read();
            $xml = api_report_export_excel($orders, api_orders_report($orders));
            header('Content-Type: application/vnd.ms-excel; charset=utf-8');
            header('Content-Disposition: attachment; filename="bao-cao-coffee-house.xls"');
            echo $xml;
            exit;
        }
        if ($route === 'customer-profile') {
            api_ensure_business_files();
            $sessionUser = $_SESSION['admin_user'] ?? null;
            if (!is_array($sessionUser)) {
                api_respond(401, ['error' => 'Vui lòng đăng nhập để xem hồ sơ khách hàng.']);
            }
            $username = $sessionUser['username'] ?? '';
            if (api_is_admin() && is_string($_GET['username'] ?? null) && $_GET['username'] !== '') {
                $username = (string) $_GET['username'];
            }
            if (($sessionUser['role'] ?? '') === 'Khách hàng' && $username !== $sessionUser['username']) {
                api_respond(403, ['error' => 'Bạn chỉ có thể xem hồ sơ của chính mình.']);
            }
            api_customer_profile_ensure($username);
            api_respond(200, api_customer_profile_read($username));
        }
        if ($route === 'menu') {
            $items = api_menu_read();
            if (!api_is_admin()) {
                $items = array_values(array_filter($items, static function (array $item): bool {
                    return $item['status'] !== 'hidden';
                }));
            }
            api_respond(200, $items);
        }
        if ($route === 'options') {
            api_respond(200, api_options_read());
        }
        if ($route === 'combos') {
            $combos = api_combos_read();
            if (!api_is_admin()) {
                $combos = array_values(array_filter($combos, static function (array $combo): bool {
                    return $combo['status'] !== 'hidden';
                }));
            }
            api_respond(200, $combos);
        }
        if ($route === 'orders') {
            api_require_admin();
            api_ensure_business_files();
            api_respond(200, api_orders_read());
        }
        if ($route === 'reports') {
            api_require_admin();
            api_ensure_business_files();
            api_respond(200, api_orders_report(api_orders_read()));
        }
        if ($route === 'users') {
            api_require_admin();
            api_respond(200, api_users_list());
        }
    }

    if ($method === 'POST') {
        if ($route === 'menu-image') {
            api_require_admin();
            api_respond(201, api_menu_image_upload());
        }
        if ($route === 'menu') {
            api_require_admin();
            api_respond(201, api_them_mon(api_read_json_payload()));
        }
        if ($route === 'combos') {
            api_require_admin();
            $combos = api_them_combo(api_read_json_payload());
            api_respond(201, $combos);
        }
        if ($route === 'orders') {
            api_respond(201, api_order_create(api_read_json_payload()));
        }
        if ($route === 'logout') {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $cookie = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $cookie['path'],
                    'domain' => $cookie['domain'],
                    'secure' => $cookie['secure'],
                    'httponly' => $cookie['httponly'],
                    'samesite' => $cookie['samesite'] ?? 'Lax',
                ]);
            }
            session_destroy();
            api_respond(200, ['success' => true]);
        }
        if ($route === 'login') {
            $createdAccount = false;
            $user = api_user_login_or_register(api_read_json_payload(), $createdAccount);
            if ($user === null) {
                api_respond(401, ['error' => 'Sai tên đăng nhập hoặc mật khẩu.']);
            }
            session_regenerate_id(true);
            $_SESSION['admin_user'] = $user;
            $response = $user;
            $response['created_account'] = $createdAccount;
            api_respond(200, $response);
        }
        if ($route === 'register') {
            $user = api_user_register(api_read_json_payload());
            session_regenerate_id(true);
            $_SESSION['admin_user'] = $user;
            api_respond(201, $user);
        }
    }

    if (preg_match('#^menu/([0-9]+)$#', $route, $matches) === 1) {
        $maMon = (int) $matches[1];
        if ($method === 'PUT') {
            api_require_admin();
            $mon = api_sua_mon($maMon, api_read_json_payload());
            if ($mon === null) {
                api_respond(404, ['error' => 'Không tìm thấy món cần cập nhật.']);
            }
            api_respond(200, $mon);
        }
        if ($method === 'DELETE') {
            api_require_admin();
            if (!api_xoa_mon($maMon)) {
                api_respond(404, ['error' => 'Không tìm thấy món cần xóa.']);
            }
            api_respond(200, ['success' => true]);
        }
    }

    if (preg_match('#^combos/([0-9]+)$#', $route, $matches) === 1) {
        $maCombo = (int) $matches[1];
        if ($method === 'PUT') {
            api_require_admin();
            $combos = api_sua_combo($maCombo, api_read_json_payload());
            if ($combos === null) {
                api_respond(404, ['error' => 'Không tìm thấy combo cần cập nhật.']);
            }
            api_respond(200, $combos);
        }
        if ($method === 'DELETE') {
            api_require_admin();
            if (!api_xoa_combo($maCombo)) {
                api_respond(404, ['error' => 'Không tìm thấy combo cần xóa.']);
            }
            api_respond(200, ['success' => true]);
        }
    }

    if ($method === 'GET' && $route === 'tables') {
        api_respond(200, api_tables_read());
    }
    if ($method === 'POST' && $route === 'tables') {
        api_require_admin();
        $payload = api_read_json_payload();
        if (!is_string($payload['zone'] ?? null)
            || !is_int($payload['seats'] ?? null)
            || !is_int($payload['size'] ?? null)
        ) {
            throw new InvalidArgumentException('Thông tin bàn mới không hợp lệ.');
        }
        api_respond(201, api_table_create($payload['zone'], $payload['seats'], $payload['size']));
    }
    if ($method === 'PUT' && preg_match('#^tables/([0-9]+)$#', $route, $matches) === 1) {
        $payload = api_read_json_payload();
        if (array_key_exists('status', $payload)) {
            api_require_admin();
            $table = api_table_set_status((int) $matches[1], (string) $payload['status']);
        } else {
            api_require_admin();
            if (!is_int($payload['seats'] ?? null) || !is_int($payload['size'] ?? null)) {
                throw new InvalidArgumentException('Thông tin sức chứa hoặc kích thước bàn không hợp lệ.');
            }
            $table = api_table_update_config((int) $matches[1], $payload['seats'], $payload['size']);
        }
        if ($table === null) {
            api_respond(404, ['error' => 'Không tìm thấy bàn.']);
        }
        api_respond(200, $table);
    }
    if ($method === 'DELETE' && preg_match('#^tables/([0-9]+)$#', $route, $matches) === 1) {
        api_require_admin();
        if (!api_table_delete((int) $matches[1])) {
            api_respond(404, ['error' => 'Không tìm thấy bàn cần xóa.']);
        }
        api_respond(200, ['success' => true]);
    }

    api_respond(404, ['error' => 'Không tìm thấy chức năng API.']);
} catch (InvalidArgumentException $error) {
    api_respond(400, ['error' => $error->getMessage()]);
} catch (Throwable $error) {
    api_respond(500, ['error' => $error->getMessage() ?: 'Không thể xử lý dữ liệu XML.']);
}
