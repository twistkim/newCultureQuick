<?php
require_once __DIR__ . '/../../inc/_bootstrap.php';
require_once __DIR__ . '/../../inc/auth.php';
require_once __DIR__ . '/../../inc/helpers.php';

header('Content-Type: application/json; charset=utf-8');

try {
    // 권한: 관리자 또는 승인된 파트너만
    if (is_admin()) {
        // pass
    } elseif (is_partner()) {
        require_partner();
    } else {
        throw new RuntimeException('권한이 없습니다.');
    }

    // 입력 파싱(JSON 우선)
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = $_POST;

    $schedule_id = (int)($in['schedule_id'] ?? 0);
    if ($schedule_id <= 0) {
        echo json_encode(['ok'=>false,'message'=>'schedule_id 필요']); exit;
    }

    // 소유권 체크
    $q = $pdo->prepare("SELECT sc.show_id, s.partner_id
                         FROM show_schedules sc
                         JOIN shows s ON s.id = sc.show_id
                        WHERE sc.id=? LIMIT 1");
    $q->execute([$schedule_id]);
    $row = $q->fetch();
    if (!$row) {
        echo json_encode(['ok'=>false,'message'=>'회차를 찾을 수 없습니다.']); exit;
    }

    if (!is_admin()) {
        $sp = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
        $sp->execute([ user()['id'] ]);
        $my_partner_id = (int)$sp->fetchColumn();
        if (!$my_partner_id || (int)$row['partner_id'] !== $my_partner_id) {
            echo json_encode(['ok'=>false,'message'=>'본인 소유 공연만 조회할 수 있습니다.']); exit;
        }
    }

    $show_id = (int)$row['show_id'];

    // 좌석등급 기준으로 inventory left join
    $sql = "SELECT t.id AS tier_key, t.name,
                   COALESCE(i.capacity, 0) AS capacity,
                   COALESCE(i.sold, 0)     AS sold
            FROM seat_tiers t
            LEFT JOIN inventory i
              ON i.seat_tier_id = t.id
             AND i.schedule_id  = ?
            WHERE t.show_id = ?
            ORDER BY t.sort_order ASC, t.id ASC";
    $st = $pdo->prepare($sql);
    $st->execute([$schedule_id, $show_id]);
    $rows = $st->fetchAll();

    echo json_encode(['ok'=>true, 'rows'=>$rows]);
} catch (Throwable $e) {
    http_response_code(200);
    echo json_encode(['ok'=>false,'message'=>$e->getMessage()]);
}