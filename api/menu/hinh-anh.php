<?php
declare(strict_types=1);

if (!defined('API_MENU_FILE')) {
    http_response_code(404);
    exit;
}

// Lưu ảnh món đã kiểm tra và trả về đường dẫn tương đối trong thư mục tài nguyên.
function api_menu_image_upload(): array
{
    $file = $_FILES['image'] ?? null;
    if (!is_array($file)) {
        throw new InvalidArgumentException('Vui lòng chọn ảnh cần tải lên.');
    }

    $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($error !== UPLOAD_ERR_OK) {
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            $message = 'Ảnh vượt quá giới hạn tải lên của máy chủ.';
        } elseif ($error === UPLOAD_ERR_NO_FILE) {
            $message = 'Vui lòng chọn ảnh cần tải lên.';
        } else {
            $message = 'Không thể nhận tệp ảnh đã chọn.';
        }
        throw new InvalidArgumentException($message);
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        throw new InvalidArgumentException('Tệp tải lên không hợp lệ.');
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false || $fileSize > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Ảnh không được vượt quá 5 MB.');
    }

    $mimeTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $imageInfo = @getimagesize($temporaryPath);
    if (!is_string($mimeType) || !isset($mimeTypes[$mimeType])
        || $imageInfo === false || ($imageInfo['mime'] ?? '') !== $mimeType
    ) {
        throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPG, PNG, WEBP hoặc GIF hợp lệ.');
    }
    if ($imageInfo[0] > 6000 || $imageInfo[1] > 6000 || $imageInfo[0] * $imageInfo[1] > 25000000) {
        throw new InvalidArgumentException('Kích thước ảnh quá lớn; vui lòng chọn ảnh tối đa 6000 × 6000 pixel.');
    }

    $uploadDirectory = dirname(__DIR__, 2) . '/tai-nguyen/hinh-anh/uploads';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh món.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $mimeTypes[$mimeType];
    if (!move_uploaded_file($temporaryPath, $uploadDirectory . '/' . $filename)) {
        throw new RuntimeException('Không thể lưu ảnh món đã tải lên.');
    }

    return ['image' => 'hinh-anh/uploads/' . $filename];
}
