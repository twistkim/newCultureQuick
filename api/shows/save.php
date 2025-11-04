<?php
/**
 * 공연 저장 (생성/수정) + 이미지 업로드
 * - METHOD: POST (multipart/form-data)
 * - IN:
 *     id?                 (수정 시)
 *     title               (필수)
 *     venue               (필수)
 *     age_limit           (선택)
 *     running_time        (선택, 분)
 *     is_active           (1|0)
 *     partner_id?         (관리자만 지정 가능; 파트너는 무시하고 본인 partner_id로 고정)
 *     poster              (파일, 선택)
 *     detail_image        (파일, 선택)
 *     csrf_token          (권장)
 * - OUT: { ok, id } or { ok:false, message }
 */

require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/helpers.php';
require_once __DIR__ . '/../../inc/uploads.php';
require_once __DIR__ . '/../../inc/csrf.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 권한: 관리자 또는 파트너(승인 상태)
    if (is_admin()) {
        // ok
    } elseif (is_partner()) {
        require_partner(); // 내부에서 승인 여부 체크한다는 가정
    } else {
        throw new RuntimeException('권한이 없습니다.');
    }

    // CSRF (폼에서 보내면 검증)
    if (!empty($_POST['csrf_token'])) {
        verify_csrf($_POST['csrf_token']);
    }

    // 입력값 파싱/정규화
    $id           = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    $title        = trim($_POST['title'] ?? '');
    $venue        = trim($_POST['venue'] ?? '');
    $age_limit    = trim($_POST['age_limit'] ?? '');
    $running_time = (int)($_POST['running_time'] ?? 0);
    $is_active    = isset($_POST['is_active']) ? (int)!!$_POST['is_active'] : 1;

    if ($title === '' || $venue === '') {
        throw new InvalidArgumentException('제목과 장소는 필수입니다.');
    }

    // partner_id 결정
    $partner_id = null;
    if (is_admin()) {
        // 관리자는 지정 가능 (선택)
        if (isset($_POST['partner_id']) && $_POST['partner_id'] !== '') {
            $partner_id = (int)$_POST['partner_id'];
            // 존재 검증 & 승인 파트너만 허용(정책에 따라 조정)
            $sp = $pdo->prepare("SELECT id FROM partners WHERE id=? AND status='approved' LIMIT 1");
            $sp->execute([$partner_id]);
            if (!$sp->fetchColumn()) {
                throw new InvalidArgumentException('존재하지 않거나 승인되지 않은 파트너입니다.');
            }
        }
    } else {
        // 파트너는 본인 고정
        $sp = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
        $sp->execute([ user()['id'] ]);
        $partner_id = (int)$sp->fetchColumn();
        if (!$partner_id) {
            throw new RuntimeException('파트너 정보가 없거나 승인되지 않았습니다.');
        }
    }

    // 기존 레코드 로딩(수정 시 소유권 검사)
    $existing = null;
    if ($id > 0) {
        $st = $pdo->prepare("SELECT id, partner_id, poster_url, detail_image_url FROM shows WHERE id=? LIMIT 1");
        $st->execute([$id]);
        $existing = $st->fetch();
        if (!$existing) {
            throw new RuntimeException('공연을 찾을 수 없습니다.');
        }
        // 파트너는 본인 소유만 수정 가능
        if (!is_admin()) {
            if ((int)$existing['partner_id'] !== (int)$partner_id) {
                throw new RuntimeException('본인 소유가 아닌 공연은 수정할 수 없습니다.');
            }
        }
        // 관리자가 partner_id를 지정하지 않았다면 기존값 유지
        if (is_admin() && !$partner_id) {
            $partner_id = (int)$existing['partner_id'];
        }
    } else {
        // 생성 시 파트너는 반드시 결정되어 있어야 함
        if (!$partner_id) {
            throw new RuntimeException('파트너 정보가 필요합니다.');
        }
    }

    // ---- 업로드 처리 ----
    // 업로드 헬퍼: inc/uploads.php에 아래 시그니처가 있다고 가정
    //   save_image_upload($field, $destDirRel, $whitelistExt=['jpg','jpeg','png','webp'])
    //   → 성공 시 "/uploads/xxx/filename.ext" (상대 경로) 반환, 업로드 없으면 null
    // 만약 프로젝트의 함수명이 다르면 아래 부분만 로컬 구현으로 바꾸면 됨.

    $poster_url = null;
    $detail_url = null;

    if (!empty($_FILES['poster']) && $_FILES['poster']['error'] !== UPLOAD_ERR_NO_FILE) {
        $poster_url = save_image_upload('poster', '/uploads/posters');
    }
    if (!empty($_FILES['detail_image']) && $_FILES['detail_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $detail_url = save_image_upload('detail_image', '/uploads/show_details');
    }

    // ---- INSERT / UPDATE ----
    if ($id > 0) {
        // UPDATE
        $fields = [
            'partner_id'   => $partner_id,
            'title'        => $title,
            'venue'        => $venue,
            'age_limit'    => $age_limit,
            'running_time' => $running_time,
            'is_active'    => $is_active,
        ];
        if ($poster_url) $fields['poster_url'] = $poster_url;
        if ($detail_url) $fields['detail_image_url'] = $detail_url;

        // 동적 쿼리
        $sets = [];
        $bind = [];
        foreach ($fields as $k=>$v) {
            $sets[] = "$k = :$k";
            $bind[":$k"] = $v;
        }
        $sets[] = "updated_at = NOW()";
        $bind[':id'] = $id;

        $sql = "UPDATE shows SET ".implode(', ', $sets)." WHERE id = :id";
        $up = $pdo->prepare($sql);
        $up->execute($bind);

        // 성공 후 리다이렉트 옵션
        if (!empty($_POST['redirect'])) {
            $dest = (is_admin() ? '/admin/shows_edit.php?id=' : '/partner/shows_edit.php?id=') . (int)$id;
            header('Location: ' . $dest);
            exit;
        }

        echo json_encode(['ok'=>true, 'id'=>(int)$id]); exit;

    } else {
        // INSERT
        $sql = "INSERT INTO shows
                (partner_id, title, poster_url, detail_image_url, venue, age_limit, running_time, is_active, admin_hide, created_at, updated_at)
                VALUES
                (:partner_id, :title, :poster_url, :detail_image_url, :venue, :age_limit, :running_time, :is_active, 0, NOW(), NOW())";
        $ins = $pdo->prepare($sql);
        $ins->execute([
            ':partner_id'      => $partner_id,
            ':title'           => $title,
            ':poster_url'      => $poster_url,
            ':detail_image_url'=> $detail_url,
            ':venue'           => $venue,
            ':age_limit'       => $age_limit,
            ':running_time'    => $running_time,
            ':is_active'       => $is_active,
        ]);
        $newId = (int)$pdo->lastInsertId();

        // 성공 후 리다이렉트 옵션 (폼 직접 제출 시)
        if (!empty($_POST['redirect'])) {
            // 기본은 파트너 편집 페이지로 이동
            $dest = '/partner/shows_edit.php?id=' . $newId;
            // 관리자가 보낸 경우 admin 편집으로도 쓸 수 있게 확장 (redirect=admin)
            if ($_POST['redirect'] === 'admin') {
                $dest = '/admin/shows_edit.php?id=' . $newId;
            }
            header('Location: ' . $dest);
            exit;
        }

        echo json_encode(['ok'=>true, 'id'=>$newId]); exit;
    }

} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['ok'=>false, 'message'=>$e->getMessage() ?: '서버 오류가 발생했습니다.']);
}