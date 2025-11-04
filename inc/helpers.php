<?php
// 공용 헬퍼 모음

if (!function_exists('h')) {
    function h($str) { return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('redirect')) {
    function redirect(string $url) {
        header('Location: ' . $url);
        exit;
    }
}

if (!function_exists('json_response')) {
    function json_response(array $data, int $status = 200) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('format_price')) {
    function format_price(int $won): string {
        return number_format($won) . '원';
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string {
        // /assets/... 또는 /uploads/... 등
        if (strpos($path, '/') === 0) return $path;
        return '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('current_path')) {
    function current_path(): string {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        return $uri ?: '/';
    }
}

//쿠폰
if (!function_exists('generate_coupon_code')) {
    function generate_coupon_code(int $segments = 2, int $len = 4, string $prefix = 'CQ'): string {
      $parts = [];
      for ($i=0; $i<$segments; $i++) {
        $parts[] = strtoupper(substr(bin2hex(random_bytes($len)), 0, $len));
      }
      return $prefix . '-' . implode('-', $parts);
    }
  }