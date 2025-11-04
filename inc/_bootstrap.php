<?php
 
# ==========================================
# 1. 세션 및 환경 설정
# ==========================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Seoul');

error_reporting(E_ALL);
ini_set('display_errors', 1);

# ==========================================
# 2. 상수 정의
# ==========================================
define('BASE_PATH', dirname(__DIR__));
define('INC_PATH',  BASE_PATH . '/inc');
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('UPLOAD_URL', '/uploads'); // 웹에서 접근 경로
define('BASE_URL', '/');          // 루트 기준 URL

# DB 설정 (Cafe24 / Local 환경에 맞게 수정)
define('DB_HOST', 'localhost');
define('DB_NAME', 'aconsulting');
define('DB_USER', 'aconsulting');
define('DB_PASS', 'RLAghltjr1');
define('DB_CHARSET', 'utf8mb4');

# ==========================================
# 3. PDO 연결
# ==========================================
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    exit("❌ DB 연결 실패: " . htmlspecialchars($e->getMessage()));
}

# ==========================================
# 4. 유틸 로드
# ==========================================
require_once INC_PATH . '/helpers.php';
require_once INC_PATH . '/auth.php';
require_once INC_PATH . '/csrf.php';
require_once INC_PATH . '/flash.php';

# ==========================================
# 5. 로그인 사용자 정보 전역 변수
# ==========================================
$current_user = user();  // auth.php 의 user() 함수에서 세션 읽기

# ==========================================
# 6. 공용 헬퍼 예시 (로그인 확인 등)
# ==========================================
// 필요시 $current_user['role'] 로 접근 가능
// 예: if (is_admin()) { ... }

# ==========================================
# 7. HTML 출력 시 안전하게 변환하는 헬퍼
# ==========================================
if (!function_exists('e')) {
    function e($str) {
        return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
    }
}

# ==========================================
# 8. 실행 확인용 (개발 중만)
# ==========================================
// echo "<!-- bootstrap loaded -->";