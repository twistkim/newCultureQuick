<?php
// 플래시 메시지 (1회성 알림)

if (!function_exists('set_flash')) {
    function set_flash(string $key, string $message): void {
        $_SESSION['_flash'][$key] = $message;
    }
}

if (!function_exists('get_flash')) {
    function get_flash(string $key, $default = null) {
        if (!isset($_SESSION['_flash'][$key])) return $default;
        $msg = $_SESSION['_flash'][$key];
        unset($_SESSION['_flash'][$key]);
        return $msg;
    }
}

if (!function_exists('has_flash')) {
    function has_flash(string $key): bool {
        return isset($_SESSION['_flash'][$key]);
    }
}