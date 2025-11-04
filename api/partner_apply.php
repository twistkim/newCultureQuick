<?php
// /api/partner_apply.php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/helpers.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/uploads.php';

header('Content-Type: application/json; charset=utf-8');

try {
    require_login();

    // multipart/form-data 전송 기준
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('잘못된 요청 방식입니다.');
    }

    // CSRF
    $csrf = $_POST['csrf_token'] ?? '';
    verify_csrf($csrf);

    $uid  = user()['id'];
    $name = trim($_POST['name'] ?? '');
    $email= trim($_POST['contact_email'] ?? '');

    if ($name === '' || $email === '') {
        throw new RuntimeException('업체명과 이메일은 필수입니다.');
    }

    // 기존 파트너 레코드 조회
    $st = $pdo->prepare("SELECT id, status, biz_doc_url FROM partners WHERE user_id=? LIMIT 1");
    $st->execute([$uid]);
    $existing = $st->fetch();

    if ($existing && $existing['status'] === 'approved') {
        throw new RuntimeException('이미 승인된 파트너입니다.');
    }

    // 서류 업로드 (선택)
    $biz_doc_url = null;
    if (!empty($_FILES['biz_doc']) && is_uploaded_file($_FILES['biz_doc']['tmp_name'])) {
        // 허용 확장자/MIME
        $allowed_ext  = ['jpg','jpeg','png','pdf'];
        $allowed_mime = ['image/jpeg','image/png','application/pdf'];

        // /uploads/partner_docs/ 에 저장 (상대경로를 DB에 보관)
        $saved = save_uploaded_file($_FILES['biz_doc'], '/uploads/partner_docs', $allowed_ext, $allowed_mime);
        if (!$saved || empty($saved['url'])) {
            throw new RuntimeException('서류 업로드에 실패했습니다.');
        }
        $biz_doc_url = $saved['url']; // 예: /uploads/partner_docs/20251104_xxxxx.pdf
    }

    // 트랜잭션
    $pdo->beginTransaction();

    if ($existing) {
        // 반려/대기 상태의 기존 신청 갱신 → 상태는 다시 pending
        $sql = "UPDATE partners
                   SET name = :name,
                       contact_email = :email,
                       status = 'pending',
                       biz_doc_url = COALESCE(:doc, biz_doc_url)
                 WHERE id = :id";
        $ps = $pdo->prepare($sql);
        $ps->execute([
            ':name'  => $name,
            ':email' => $email,
            ':doc'   => $biz_doc_url,
            ':id'    => $existing['id'],
        ]);
        $partner_id = (int)$existing['id'];
    } else {
        // 신규 신청
        $sql = "INSERT INTO partners (user_id, name, contact_email, status, biz_doc_url, created_at)
                VALUES (:uid, :name, :email, 'pending', :doc, NOW())";
        $ps = $pdo->prepare($sql);
        $ps->execute([
            ':uid'   => $uid,
            ':name'  => $name,
            ':email' => $email,
            ':doc'   => $biz_doc_url,
        ]);
        $partner_id = (int)$pdo->lastInsertId();
    }

    if ($pdo->inTransaction()) $pdo->commit();

    echo json_encode([
        'ok' => true,
        'partner_id' => $partner_id,
        'message' => '파트너 신청이 접수되었습니다. 관리자 승인 후 이용 가능합니다.'
    ]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(200);
    echo json_encode([
        'ok' => false,
        'message' => $e->getMessage() ?: '서버 오류가 발생했습니다.'
    ]);
}