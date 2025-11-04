<?php
require_once __DIR__ . '/inc/_bootstrap.php';

// 세션 비우기 (로그아웃)
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}
session_destroy();

set_flash('success', '로그아웃되었습니다.');
redirect('/');