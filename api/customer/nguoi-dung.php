<?php
declare(strict_types=1);

// Đọc danh sách tài khoản để hiển thị trong phần quản trị.
function api_users_list(): array
{
    api_ensure_business_files();
    $root = api_xml_document(API_USERS_FILE);
    $users = [];
    foreach ($root->user as $user) {
        $username = api_xml_text($user, 'username');
        $profile = api_xml_text($user, 'role') === 'Khách hàng'
            ? api_customer_profile_ensure($username)
            : null;
        $users[] = [
            'username' => $username,
            'role' => api_xml_text($user, 'role'),
            'points' => $profile['points'] ?? 0,
            'lifetime_spent' => $profile['lifetime_spent'] ?? 0,
            'order_count' => $profile['order_count'] ?? 0,
        ];
    }
    return $users;
}

function api_customer_profile_path(string $username): string
{
    if (preg_match('/^[\p{L}\p{N}_.-]{3,32}$/u', $username) !== 1) {
        throw new InvalidArgumentException('Tên khách hàng không hợp lệ.');
    }
    return API_CUSTOMER_DIRECTORY . '/' . rawurlencode($username) . '.xml';
}

function api_customer_profile_ensure(string $username): array
{
    if (!is_dir(API_CUSTOMER_DIRECTORY)
        && !mkdir(API_CUSTOMER_DIRECTORY, 0755, true)
        && !is_dir(API_CUSTOMER_DIRECTORY)
    ) {
        throw new RuntimeException('Không thể tạo thư mục dữ liệu khách hàng.');
    }

    $path = api_customer_profile_path($username);
    if (!is_file($path)) {
        $root = new SimpleXMLElement(
            '<?xml version="1.0" encoding="UTF-8"?><customer />'
        );
        $root->addAttribute('username', $username);
        $root->addChild('points', '0');
        $root->addChild('lifetime_spent', '0');
        $root->addChild('order_count', '0');
        $root->addChild('last_order_at', '');
        $root->addChild('orders');
        api_save_xml($path, $root);
    }
    return api_customer_profile_read($username);
}

function api_customer_profile_read(string $username): array
{
    $path = api_customer_profile_path($username);
    if (!is_file($path)) {
        return [
            'username' => $username,
            'points' => 0,
            'lifetime_spent' => 0,
            'order_count' => 0,
            'last_order_at' => '',
            'orders' => [],
        ];
    }

    $root = api_xml_document($path);
    $orders = [];
    foreach ($root->orders->order ?? [] as $order) {
        $orders[] = [
            'id' => api_xml_text($order, 'id'),
            'created_at' => api_xml_text($order, 'created_at'),
            'total' => (int) api_xml_text($order, 'total', '0'),
            'points' => (int) api_xml_text($order, 'points', '0'),
        ];
    }
    return [
        'username' => $username,
        'points' => (int) api_xml_text($root, 'points', '0'),
        'lifetime_spent' => (int) api_xml_text($root, 'lifetime_spent', '0'),
        'order_count' => (int) api_xml_text($root, 'order_count', '0'),
        'last_order_at' => api_xml_text($root, 'last_order_at'),
        'orders' => $orders,
    ];
}

function api_customer_profile_append_order(array $order): void
{
    $username = trim($order['customer']);
    if ($username === '') {
        return;
    }
    api_ensure_business_files();
    $root = api_xml_document(API_USERS_FILE);
    $isRegisteredCustomer = false;
    foreach ($root->user as $user) {
        if (api_xml_text($user, 'username') === $username
            && api_xml_text($user, 'role') === 'Khách hàng'
        ) {
            $isRegisteredCustomer = true;
            break;
        }
    }
    if (!$isRegisteredCustomer) {
        return;
    }

    api_customer_profile_ensure($username);
    $path = api_customer_profile_path($username);
    $profile = api_xml_document($path);

    // Quy tac mac dinh: 1 diem cho moi 1.000 VND tong thanh toan, lam tron xuong.
    $earnedPoints = (int) floor(max(0, $order['total']) / 1000);
    $points = (int) api_xml_text($profile, 'points', '0') + $earnedPoints;
    $lifetimeSpent = (int) api_xml_text($profile, 'lifetime_spent', '0') + max(0, $order['total']);
    $orderCount = (int) api_xml_text($profile, 'order_count', '0') + 1;

    $profile->points = (string) $points;
    $profile->lifetime_spent = (string) $lifetimeSpent;
    $profile->order_count = (string) $orderCount;
    $profile->last_order_at = htmlspecialchars($order['created_at'], ENT_XML1 | ENT_QUOTES, 'UTF-8');

    $orderElement = $profile->orders->addChild('order');
    $orderElement->addChild('id', htmlspecialchars($order['id'], ENT_XML1 | ENT_QUOTES, 'UTF-8'));
    $orderElement->addChild('created_at', htmlspecialchars($order['created_at'], ENT_XML1 | ENT_QUOTES, 'UTF-8'));
    $orderElement->addChild('total', (string) max(0, $order['total']));
    $orderElement->addChild('points', (string) $earnedPoints);
    api_save_xml($path, $profile);
}

// Kiểm tra tên đăng nhập và mật khẩu, trả về thông tin người dùng hợp lệ.
function api_user_login(array $payload): ?array
{
    api_ensure_business_files();
    $username = $payload['username'] ?? null;
    $password = $payload['password'] ?? null;
    if (!is_string($username) || !is_string($password)) {
        return null;
    }

    $root = api_xml_document(API_USERS_FILE);
    foreach ($root->user as $user) {
        $storedUsername = api_xml_text($user, 'username');
        $storedPassword = api_xml_text($user, 'password');
        $passwordInfo = password_get_info($storedPassword);
        $passwordMatches = $passwordInfo['algoName'] === 'unknown'
            ? hash_equals($storedPassword, $password)
            : password_verify($password, $storedPassword);

        if ($storedUsername === $username && $passwordMatches) {
            if (api_xml_text($user, 'role') === 'Khách hàng') {
                api_customer_profile_ensure($storedUsername);
            }
            return [
                'username' => $storedUsername,
                'role' => api_xml_text($user, 'role'),
            ];
        }
    }
    return null;
}

// Tạo tài khoản mới với quyền khách hàng; mật khẩu chỉ được lưu dạng hash.
function api_user_register(array $payload): array
{
    $username = $payload['username'] ?? null;
    $password = $payload['password'] ?? null;
    if (!is_string($username) || preg_match('/^[\p{L}\p{N}_.-]{3,32}$/u', $username) !== 1) {
        throw new InvalidArgumentException('Tên đăng nhập phải dài 3–32 ký tự và chỉ gồm chữ, số, dấu chấm, gạch ngang hoặc gạch dưới.');
    }
    if (!is_string($password) || $password === '' || strlen($password) > 72) {
        throw new InvalidArgumentException('Mật khẩu không được để trống và tối đa 72 byte.');
    }

    api_ensure_business_files();
    return api_with_xml_lock(static function () use ($username, $password): array {
        $root = api_xml_document(API_USERS_FILE);
        if ($root->getName() !== 'users') {
            throw new RuntimeException('Tệp nguoi-dung.xml không đúng định dạng tài khoản.');
        }

        foreach ($root->user as $existingUser) {
            if (mb_strtolower(api_xml_text($existingUser, 'username'), 'UTF-8')
                === mb_strtolower($username, 'UTF-8')
            ) {
                throw new InvalidArgumentException('Tên đăng nhập đã được sử dụng.');
            }
        }

        $user = $root->addChild('user');
        $user->addChild('username', htmlspecialchars($username, ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        $user->addChild('password', password_hash($password, PASSWORD_DEFAULT));
        $user->addChild('role', htmlspecialchars('Khách hàng', ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        api_save_xml(API_USERS_FILE, $root);
        api_customer_profile_ensure($username);

        return ['username' => $username, 'role' => 'Khách hàng'];
    });
}

function api_user_login_or_register(array $payload, bool &$createdAccount): ?array
{
    $createdAccount = false;
    $user = api_user_login($payload);
    if ($user !== null) {
        return $user;
    }

    $username = $payload['username'] ?? null;
    $password = $payload['password'] ?? null;
    if (!is_string($username)
        || preg_match('/^[\p{L}\p{N}_.-]{3,32}$/u', $username) !== 1
        || !is_string($password)
        || $password === ''
        || strlen($password) > 72
    ) {
        return null;
    }

    $root = api_xml_document(API_USERS_FILE);
    foreach ($root->user as $existingUser) {
        if (mb_strtolower(api_xml_text($existingUser, 'username'), 'UTF-8')
            === mb_strtolower($username, 'UTF-8')
        ) {
            return null;
        }
    }

    try {
        $user = api_user_register($payload);
    } catch (InvalidArgumentException $error) {
        return null;
    }

    $createdAccount = true;
    return $user;
}
