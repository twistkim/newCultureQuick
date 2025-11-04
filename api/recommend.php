<?php
require_once __DIR__ . '/../inc/_bootstrap.php'; // PDO, 헬퍼 로드

header('Content-Type: application/json; charset=utf-8');

try {
    // ---- 입력 파싱 (JSON 우선, 폼 대체 허용) ----
    $raw = file_get_contents('php://input');
    $in  = json_decode($raw, true);
    if (!is_array($in)) $in = [];
    $prompt = trim($in['prompt'] ?? ($_POST['prompt'] ?? ''));

    // ---- 키워드 전처리 ----
    $keywords = [];
    if ($prompt !== '') {
        $tmp = preg_split('/[\s,]+/u', mb_strtolower($prompt));
        $stop = ['과','와','및','는','은','이','가','를','을','에','에서','로','으로','의','and','the','a','to','in','on','at','for','of'];
        foreach ($tmp as $t) {
            $t = trim($t);
            if ($t === '' || mb_strlen($t) < 2) continue;               // 너무 짧은 토큰 제거
            if (in_array($t, $stop, true)) continue;                    // 불용어 제거
            $keywords[] = $t;
        }
        // 중복 제거
        $keywords = array_values(array_unique($keywords));
    }

    // ---- 추천 쿼리 구성 ----
    if (!empty($keywords)) {
        // 점수화: 제목(3점) + 장소(2점) 키워드 매칭 합계
        $scoreSql = '0';
        $params   = [];
        foreach ($keywords as $i => $kw) {
            $p = ":k{$i}";
            $params[$p] = '%' . $kw . '%';
            $scoreSql .= " + (CASE WHEN s.title LIKE {$p} THEN 3 ELSE 0 END)"
                       .  " + (CASE WHEN s.venue LIKE {$p} THEN 2 ELSE 0 END)";
        }

        $sql = "
            SELECT s.id,
                   ($scoreSql) AS score
            FROM shows s
            WHERE s.is_active = 1
              AND s.admin_hide = 0
            ORDER BY score DESC, s.id DESC
            LIMIT 5
        ";
        $st = $pdo->prepare($sql);
        foreach ($params as $k => $v) $st->bindValue($k, $v, PDO::PARAM_STR);
        $st->execute();
        $candidates = $st->fetchAll();

        // 점수가 모두 0이면 키워드 기반 매칭이 약한 것이므로 최신 공개작으로 폴백
        $pickId = null;
        if (!empty($candidates)) {
            $allZero = true;
            foreach ($candidates as $c) {
                if ((int)$c['score'] > 0) { $allZero = false; break; }
            }
            if ($allZero) {
                $st2 = $pdo->query("
                    SELECT s.id
                    FROM shows s
                    WHERE s.is_active=1 AND s.admin_hide=0
                    ORDER BY s.id DESC
                    LIMIT 5
                ");
                $fallback = $st2->fetchAll();
                if (!empty($fallback)) {
                    $pickId = (int)$fallback[0]['id'];
                }
            } else {
                // 상위 후보 중 첫 번째(혹은 임의) 선택
                $pickId = (int)$candidates[0]['id'];
            }
        }
    } else {
        // 키워드가 비어있다면 최신 공개작에서 추천
        $st = $pdo->query("
            SELECT s.id
            FROM shows s
            WHERE s.is_active=1 AND s.admin_hide=0
            ORDER BY s.id DESC
            LIMIT 5
        ");
        $rows = $st->fetchAll();
        $pickId = !empty($rows) ? (int)$rows[0]['id'] : null;
    }

    if (empty($pickId)) {
        echo json_encode(['ok' => false, 'message' => '추천 가능한 공연이 없습니다.']);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'recommended_show_id' => $pickId,
        // 'debug' => ['keywords'=>$keywords] // 필요 시 주석 해제
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => '서버 오류: '.$e->getMessage()]);
}