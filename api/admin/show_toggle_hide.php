<?php
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    require_admin(); // 관리자만

    // JSON 우선, 폼 fallback
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    // CSRF(Optional): 프론트에서 보내면 검증
    if (!empty($in['csrf_token'])) {
        verify_csrf($in['csrf_token']); // 유효하지 않으면 예외
    }

    $id = (int)($in['id'] ?? 0);
    // value가 명시되면 그 값으로 설정(0/1), 없으면 토글
    $value = $in['value'] ?? null;
    $forceValue = null;
    if ($value !== null && $value !== '') {
        $forceValue = (int)$value ? 1 : 0;
    }

    if ($id <= 0) {
        echo json_encode(['ok' => false, 'message' => '잘못된 요청입니다(id).']); exit;
    }

    // 쇼 존재 확인
    $st = $pdo->prepare("SELECT id, admin_hide FROM shows WHERE id=? LIMIT 1");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        echo json_encode(['ok' => false, 'message' => '공연을 찾을 수 없습니다.']); exit;
    }

    $current = (int)$row['admin_hide'];
    $next = ($forceValue === null) ? (1 - $current) : $forceValue;

    // 업데이트
    $up = $pdo->prepare("UPDATE shows SET admin_hide=?, updated_at=NOW() WHERE id=?");
    $up->execute([$next, $id]);

    echo json_encode([
        'ok' => true,
        'id' => (int)$id,
        'admin_hide' => (int)$next
    ]);
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['ok' => false, 'message' => $e->getMessage() ?: '서버 오류가 발생했습니다.']);
}