<?php
// inc/auth.php — 로그인 & 권한 유틸 (세션 일원화)
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/**
 * 현재 로그인 유저 반환.
 * - 우선 $_SESSION['user'] 사용
 * - 없고 user_id만 있으면 DB에서 조회하여 $_SESSION['user']로 승격
 */
function user(): ?array {
    if (isset($_SESSION['user']) && is_array($_SESSION['user']) && !empty($_SESSION['user']['id'])) {
        return $_SESSION['user'];
    }
    if (!isset($_SESSION['user_id'])) return null;

    static $cache = null;
    if ($cache !== null) return $cache;

    global $pdo;
    if (!$pdo) return null;

    $stmt = $pdo->prepare("SELECT id, email, name, role, created_at FROM users WHERE id=? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch();
    if (!$u) {
        // 세션 유실 대비
        unset($_SESSION['user_id'], $_SESSION['user']);
        return null;
    }
    // 세션에 표준 형태로 보관
    $_SESSION['user'] = [
        'id'    => (int)$u['id'],
        'email' => $u['email'],
        'name'  => $u['name'],
        'role'  => $u['role'],
    ];
    $cache = $_SESSION['user'];
    return $cache;
}

/**
 * 지정 ID로 로그인 처리 (세션 고정화 방지 포함)
 */
function login_by_id(int $user_id): bool {
    global $pdo;
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user_id;

    // 사용자 정보를 세션에 즉시 적재
    if ($pdo) {
        $stmt = $pdo->prepare("SELECT id, email, name, role FROM users WHERE id=? LIMIT 1");
        $stmt->execute([$user_id]);
        if ($row = $stmt->fetch()) {
            $_SESSION['user'] = [
                'id'    => (int)$row['id'],
                'email' => $row['email'],
                'name'  => $row['name'],
                'role'  => $row['role'],
            ];
        }
    }

    /**
     * 세션 내 역할 보정: DB에 approved 파트너가 있으면 세션 role을 'partner'로 승격
     */
    function _ensure_partner_role_in_session(): void {
        $u = user();
        if (!$u) return;
        if (($u['role'] ?? '') !== 'partner') {
            global $pdo;
            if ($pdo) {
                $st = $pdo->prepare("SELECT 1 FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
                $st->execute([ (int)$u['id'] ]);
                if ($st->fetchColumn()) {
                    $_SESSION['user']['role'] = 'partner';
                }
            }
        }
    }

    _ensure_partner_role_in_session();
    return true;
}

/**
 * 로그아웃
 */
function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time()-42000, $params['path'], $params['domain'], $params['secure'] ?? false, $params['httponly'] ?? true);
    }
    session_destroy();
}

/** 편의 체크 */
function is_logged_in(): bool { return !!user(); }
function is_admin(): bool { return user() && (user()['role'] === 'admin'); }
function is_partner(): bool {
    $u = user();
    if (!$u) return false;
    if (($u['role'] ?? '') === 'partner') return true;
    global $pdo;
    if (!$pdo) return false;
    $st = $pdo->prepare("SELECT 1 FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
    $st->execute([ (int)$u['id'] ]);
    return (bool)$st->fetchColumn();
}

/**
 * 파트너 상태 / 파트너 ID
 */
function partner_status(?int $user_id = null): ?string {
    $u = user();
    if ($user_id === null) $user_id = $u['id'] ?? null;
    if (!$user_id) return null;
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT status
        FROM partners
        WHERE user_id=?
        ORDER BY FIELD(status,'approved','pending','rejected') DESC, id DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $row = $stmt->fetch();
    return $row['status'] ?? null;
}

function partner_id(?int $user_id = null): ?int {
    $u = user();
    if ($user_id === null) $user_id = $u['id'] ?? null;
    if (!$user_id) return null;
    global $pdo;
    // 우선 approved 우선, 없으면 최신 신청 반환
    $stmt = $pdo->prepare("
        SELECT id
        FROM partners
        WHERE user_id=?
        ORDER BY FIELD(status,'approved','pending','rejected') DESC, id DESC
        LIMIT 1
    ");
    $stmt->execute([$user_id]);
    $id = $stmt->fetchColumn();
    return $id ? (int)$id : null;
}

/**
 * 헤더 배지용 장바구니 카운트
 */
function get_cart_count(): int {
    $u = user();
    if (!$u) return 0;
    global $pdo;
    if (!$pdo) return 0;

    // 최신 cart id
    $st = $pdo->prepare("SELECT id FROM carts WHERE user_id=? ORDER BY id DESC LIMIT 1");
    $st->execute([$u['id']]);
    $cart_id = (int)$st->fetchColumn();
    if (!$cart_id) return 0;

    $st2 = $pdo->prepare("SELECT COALESCE(SUM(qty),0) FROM cart_items WHERE cart_id=?");
    $st2->execute([$cart_id]);
    return (int)$st2->fetchColumn();
}

/** 가드 */
function require_login(): void {
    if (!is_logged_in()) {
        if (function_exists('set_flash')) set_flash('error', '로그인이 필요합니다.');
        if (function_exists('redirect')) redirect('/login.php');
        exit;
    }
}

function require_admin(): void {
    require_login();
    if (!is_admin()) {
        if (function_exists('set_flash')) set_flash('error', '관리자 전용 페이지입니다.');
        if (function_exists('redirect')) redirect('/');
        exit;
    }
}

function require_partner(): void {
    require_login();
    if (!is_partner()) {
        // 상태에 따라 메시지 차등 안내
        $ps = partner_status();
        if ($ps === 'pending') {
            if (function_exists('set_flash')) set_flash('error', '파트너 승인 대기 상태입니다. 승인 후 이용 가능합니다.');
            if (function_exists('redirect')) redirect('/partner/apply.php');
        } else if ($ps === 'rejected') {
            if (function_exists('set_flash')) set_flash('error', '파트너 신청이 반려되었습니다. 정보를 수정해 다시 신청해주세요.');
            if (function_exists('redirect')) redirect('/partner/apply.php');
        } else {
            if (function_exists('set_flash')) set_flash('error', '파트너 전용 페이지입니다.');
            if (function_exists('redirect')) redirect('/');
        }
        exit;
    }
}