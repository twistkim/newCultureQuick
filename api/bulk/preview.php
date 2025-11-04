<?php
// /api/bulk/preview.php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');

error_reporting(EALL);
ini_set('display_errors','0');
set_error_handler(function($severity,$message,$file,$line){
  throw new ErrorException($message, 0, $severity, $file, $line);
});
register_shutdown_function(function(){
  $e = error_get_last();
  if ($e && in_array($e['type'], [E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR], true)) {
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>'FATAL: '.$e['message'].' @'.$e['file'].':'.$e['line']], JSON_UNESCAPED_UNICODE);
  }
});

try {
  // ✅ 웹루트 기준이 아니라, 파일 위치 기준으로 2단계 상위 → /aconsulting/www
  $ROOT = dirname(__DIR__, 2);
  $INC  = $ROOT . '/inc';

  // ✅ bootstrap.php 혹은 _bootstrap.php 둘 다 지원
  $bootstrapCandidates = [$INC.'/bootstrap.php', $INC.'/_bootstrap.php'];
  $bootLoaded = false;
  foreach ($bootstrapCandidates as $p) {
    if (file_exists($p)) { require_once $p; $bootLoaded = true; break; }
  }
  if (!$bootLoaded) {
    throw new RuntimeException("bootstrap not found: ".implode(', ', $bootstrapCandidates));
  }

  // 나머지 inc들도 존재하는지 확인 후 로드
  foreach (['auth.php','helpers.php'] as $f) {
    $full = $INC . '/' . $f;
    if (!file_exists($full)) throw new RuntimeException("missing include: {$full}");
    require_once $full;
  }
  // 조회성이라 csrf는 생략 가능. 필요하면 위 배열에 'csrf.php' 추가.

  if (!is_admin() && !is_partner()) {
    throw new RuntimeException('권한이 없습니다.');
  }

  // ✅ JSON/폼/GET 모두 지원
  $token = '';
  $ct = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
  if (stripos($ct, 'application/json') !== false) {
    $raw = file_get_contents('php://input') ?: '';
    $json = json_decode($raw, true);
    if (is_array($json) && !empty($json['token'])) $token = (string)$json['token'];
  }
  if ($token==='') $token = trim((string)($_POST['token'] ?? ''));
  if ($token==='') $token = trim((string)($_GET['token'] ?? ''));
  if ($token==='') throw new InvalidArgumentException('token이 필요합니다.');

  // bulk_jobs 조회
  $st = $pdo->prepare("SELECT * FROM bulk_jobs WHERE token=? LIMIT 1");
  $st->execute([$token]);
  $job = $st->fetch();
  if (!$job) throw new RuntimeException('토큰을 찾을 수 없습니다.');

  // 파트너는 본인 것만
  if (!is_admin() && (int)$job['user_id'] !== (int)user()['id']) {
    throw new RuntimeException('본인 작업만 조회할 수 있습니다.');
  }

  // 만료 체크
  if (!empty($job['expires_at']) && strtotime($job['expires_at']) < time()) {
    throw new RuntimeException('토큰이 만료되었습니다. 다시 검사하세요.');
  }

  $payload = json_decode($job['payload_json'] ?? 'null', true);
  if (!is_array($payload)) $payload = ['tiers'=>[], 'schedules'=>[], 'inventory'=>[]];

  echo json_encode([
    'ok' => true,
    'show_id' => (int)$job['show_id'],
    'counts' => [
      'tiers' => count($payload['tiers'] ?? []),
      'schedules' => count($payload['schedules'] ?? []),
      'inventory' => count($payload['inventory'] ?? []),
    ],
    'data' => $payload,
  ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
  http_response_code(200);
  echo json_encode(['ok'=>false,'message'=>$e->getMessage()], JSON_UNESCAPED_UNICODE);
}