<?php
// 파일 업로드 유틸

function handle_upload(array $file, string $subdir, array $allowed_ext = ['jpg','jpeg','png','webp'], int $max_size_mb = 5): string {
    if (!isset($file['error']) || is_array($file['error'])) {
        throw new RuntimeException('업로드 데이터가 올바르지 않습니다.');
    }
    switch ($file['error']) {
        case UPLOAD_ERR_OK: break;
        case UPLOAD_ERR_NO_FILE: throw new RuntimeException('파일이 전송되지 않았습니다.');
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE: throw new RuntimeException('파일이 너무 큽니다.');
        default: throw new RuntimeException('알 수 없는 업로드 오류가 발생했습니다.');
    }

    $size_limit = $max_size_mb * 1024 * 1024;
    if (($file['size'] ?? 0) > $size_limit) {
        throw new RuntimeException('파일 용량 제한을 초과했습니다. (최대 ' . $max_size_mb . 'MB)');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    $ext_map = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!$ext && isset($ext_map[$mime])) $ext = $ext_map[$mime];

    if (!in_array($ext, $allowed_ext, true)) {
        throw new RuntimeException('허용되지 않은 파일 형식입니다.');
    }

    $safe_dir = rtrim(UPLOAD_PATH . '/' . trim($subdir, '/'), '/');
    if (!is_dir($safe_dir)) {
        if (!mkdir($safe_dir, 0755, true)) {
            throw new RuntimeException('업로드 디렉터리를 생성할 수 없습니다.');
        }
    }

    $basename = bin2hex(random_bytes(16)) . '.' . $ext;
    $dest_path = $safe_dir . '/' . $basename;
    if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
        throw new RuntimeException('파일 저장에 실패했습니다.');
    }
    chmod($dest_path, 0644);

    // 웹에서 접근 가능한 URL 경로 반환 (상대경로)
    $public_url = rtrim(UPLOAD_URL . '/' . trim($subdir, '/'), '/') . '/' . $basename;
    return $public_url;
}

// 새 유틸: 파일 배열을 직접 받아 저장하고 [url, path] 모두 반환
if (!function_exists('save_uploaded_file')) {
    /**
     * @param array  $file         $_FILES['...']
     * @param string $destDirRel   '/uploads/partner_docs' 처럼 전달 가능 (또는 'partner_docs')
     * @param array  $allowed_ext  예: ['jpg','jpeg','png','pdf']
     * @param array  $allowed_mime 예: ['image/jpeg','image/png','application/pdf']
     * @param int    $max_size_mb  기본 10MB
     * @return array|null          ['url'=>상대URL, 'path'=>절대경로]
     */
    function save_uploaded_file(array $file, string $destDirRel, array $allowed_ext, array $allowed_mime, int $max_size_mb = 10): ?array {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('업로드 데이터가 올바르지 않습니다.');
        }
        switch ($file['error']) {
            case UPLOAD_ERR_OK: break;
            case UPLOAD_ERR_NO_FILE: return null; // 업로드 없음
            case UPLOAD_ERR_INI_SIZE:
            case UPLOAD_ERR_FORM_SIZE: throw new RuntimeException('파일이 너무 큽니다.');
            default: throw new RuntimeException('알 수 없는 업로드 오류가 발생했습니다.');
        }

        $size_limit = $max_size_mb * 1024 * 1024;
        if (($file['size'] ?? 0) > $size_limit) {
            throw new RuntimeException('파일 용량 제한을 초과했습니다. (최대 ' . $max_size_mb . 'MB)');
        }

        // MIME/확장자 검사
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        $ext_map = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
            'application/pdf' => 'pdf',
        ];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!$ext && isset($ext_map[$mime])) $ext = $ext_map[$mime];

        if (!in_array($ext, $allowed_ext, true)) {
            throw new RuntimeException('허용되지 않은 파일 확장자입니다.');
        }
        if (!empty($allowed_mime) && (!in_array($mime, $allowed_mime, true))) {
            throw new RuntimeException('허용되지 않은 파일 형식입니다.');
        }

        // '/uploads/partner_docs' → 'partner_docs' 로 정규화
        $subdir = ltrim($destDirRel, '/');
        if (strpos($subdir, 'uploads/') === 0) {
            $subdir = substr($subdir, strlen('uploads/'));
        }
        $subdir = trim($subdir, '/');

        // 저장 경로 생성
        $safe_dir = rtrim(UPLOAD_PATH . '/' . $subdir, '/');
        if (!is_dir($safe_dir)) {
            if (!mkdir($safe_dir, 0755, true)) {
                throw new RuntimeException('업로드 디렉터리를 생성할 수 없습니다.');
            }
        }

        // 랜덤 파일명
        $basename = date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $dest_path = $safe_dir . '/' . $basename;

        if (!move_uploaded_file($file['tmp_name'], $dest_path)) {
            throw new RuntimeException('파일 저장에 실패했습니다.');
        }
        @chmod($dest_path, 0644);

        // 웹 접근 URL
        $public_url = rtrim(UPLOAD_URL . '/' . $subdir, '/') . '/' . $basename;

        return [
            'url'  => $public_url,
            'path' => $dest_path,
        ];
    }
}

// 호환 래퍼: save_image_upload(field, '/uploads/posters', ...)
if (!function_exists('save_image_upload')) {
    function save_image_upload(string $field, string $destDirRel, array $allowed_ext=['jpg','jpeg','png','webp'], int $max_size_mb=5): ?string {
        if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
            return null; // 업로드하지 않은 경우 null 반환
        }
        // '/uploads/posters' 같은 입력을 'posters'로 정규화
        $subdir = ltrim($destDirRel, '/');
        if (strpos($subdir, 'uploads/') === 0) {
            $subdir = substr($subdir, strlen('uploads/'));
        }
        $subdir = ltrim($subdir, '/');
        return handle_upload($_FILES[$field], $subdir, $allowed_ext, $max_size_mb);
    }
}