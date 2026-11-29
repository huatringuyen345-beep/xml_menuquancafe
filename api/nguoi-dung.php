<?php
declare(strict_types=1);

// Đọc danh sách tài khoản để hiển thị trong phần quản trị.
function api_users_list(): array
{
    api_ensure_business_files();
    $root = api_xml_document(API_USERS_FILE);
    $users = [];
    foreach ($root->user as $user) {
        $users[] = [
            'username' => api_xml_text($user, 'username'),
            'role' => api_xml_text($user, 'role'),
        ];
    }
    return $users;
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

        return ['username' => $username, 'role' => 'Khách hàng'];
    });
}
