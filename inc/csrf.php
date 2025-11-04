<?php
// CSRF 토큰

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(?string $token): bool {
        return isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], (string)$token);
    }
}

if (!function_exists('require_csrf')) {
    function require_csrf(): void {
        $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
        if (!verify_csrf($token)) {
            json_response(['ok'=>false,'message'=>'보안 토큰이 유효하지 않습니다. 다시 시도해주세요.'], 400);
        }
    }
}

if (!function_exists('csrf_input')) {
    function csrf_input(): string {
        return '<input type="hidden" name="csrf_token" value="'.h(csrf_token()).'">';
    }
}