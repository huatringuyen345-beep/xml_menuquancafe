<?php
declare(strict_types=1);

require __DIR__ . '/khoi-tao.php';
require __DIR__ . '/thuc-don.php';
require __DIR__ . '/browseXml.php';
require __DIR__ . '/appendXml.php';
require __DIR__ . '/updateXml.php';
require __DIR__ . '/removeXml.php';
require __DIR__ . '/hinh-anh.php';
require __DIR__ . '/don-hang.php';
require __DIR__ . '/nguoi-dung.php';
require __DIR__ . '/ban.php';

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
                    static fn(array $order): bool => $order['id'] === $orderId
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
        if ($route === 'menu') {
            $items = api_menu_read();
            if (!api_is_admin()) {
                $items = array_values(array_filter($items, static fn(array $item): bool => $item['status'] !== 'hidden'));
            }
            api_respond(200, $items);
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
            api_respond(201, api_menu_create(api_read_json_payload()));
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
            $user = api_user_login(api_read_json_payload());
            if ($user === null) {
                api_respond(401, ['error' => 'Sai tên đăng nhập hoặc mật khẩu.']);
            }
            session_regenerate_id(true);
            $_SESSION['admin_user'] = $user;
            api_respond(200, $user);
        }
        if ($route === 'register') {
            $user = api_user_register(api_read_json_payload());
            session_regenerate_id(true);
            $_SESSION['admin_user'] = $user;
            api_respond(201, $user);
        }
    }

    if (preg_match('#^menu/([0-9]+)$#', $route, $matches) === 1) {
        $itemId = (int) $matches[1];
        if ($method === 'PUT') {
            api_require_admin();
            $item = api_menu_update($itemId, api_read_json_payload());
            if ($item === null) {
                api_respond(404, ['error' => 'Không tìm thấy món cần cập nhật.']);
            }
            api_respond(200, $item);
        }
        if ($method === 'DELETE') {
            api_require_admin();
            if (!api_menu_delete($itemId)) {
                api_respond(404, ['error' => 'Không tìm thấy món cần xóa.']);
            }
            api_respond(200, ['success' => true]);
        }
    }

    if ($method === 'GET' && $route === 'tables') {
        api_respond(200, api_tables_read());
    }
    if ($method === 'PUT' && preg_match('#^tables/([0-9]+)$#', $route, $matches) === 1) {
        api_require_admin();
        $payload = api_read_json_payload();
        $table = api_table_set_status((int) $matches[1], (string) ($payload['status'] ?? ''));
        if ($table === null) {
            api_respond(404, ['error' => 'Không tìm thấy bàn.']);
        }
        api_respond(200, $table);
    }

    api_respond(404, ['error' => 'Không tìm thấy chức năng API.']);
} catch (InvalidArgumentException $error) {
    api_respond(400, ['error' => $error->getMessage()]);
} catch (Throwable $error) {
    api_respond(500, ['error' => $error->getMessage() ?: 'Không thể xử lý dữ liệu XML.']);
}
