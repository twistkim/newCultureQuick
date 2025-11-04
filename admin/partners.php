<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_admin();

// ----- POST: 승인/거절 처리 -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  require_csrf();
  $pid    = (int)($_POST['id'] ?? 0);
  $action = $_POST['action'] ?? '';
  $allow  = ['approve','reject'];
  if ($pid <= 0 || !in_array($action, $allow, true)) {
    set_flash('error','잘못된 요청입니다.');
    redirect('/admin/partners.php');
  }

  try {
    $pdo->beginTransaction();

    // 존재 확인
    $st = $pdo->prepare("SELECT id, status FROM partners WHERE id=? FOR UPDATE");
    $st->execute([$pid]);
    $p = $st->fetch();
    if (!$p) {
      throw new RuntimeException('파트너 정보를 찾을 수 없습니다.');
    }

    $new = $action === 'approve' ? 'approved' : 'rejected';
    // 상태 변경
    $st2 = $pdo->prepare("UPDATE partners SET status=? WHERE id=?");
    $st2->execute([$new, $pid]);

    // 해당 파트너의 사용자 식별
    $stU = $pdo->prepare("SELECT user_id FROM partners WHERE id=?");
    $stU->execute([$pid]);
    $uid = (int)$stU->fetchColumn();

    if ($uid > 0) {
      if ($new === 'approved') {
        // 승인: role을 partner로 승격
        $pdo->prepare("UPDATE users SET role='partner' WHERE id=?")->execute([$uid]);
      } else {
        // 거절: 동일 사용자의 다른 approved 파트너가 없을 때만 user로 강등
        $chk = $pdo->prepare("SELECT COUNT(*) FROM partners WHERE user_id=? AND status='approved'");
        $chk->execute([$uid]);
        $hasApproved = (int)$chk->fetchColumn() > 0;
        if (!$hasApproved) {
          $pdo->prepare("UPDATE users SET role='user' WHERE id=?")->execute([$uid]);
        }
      }
    }

    $pdo->commit();
    set_flash('success', $action==='approve' ? '승인 처리되었습니다.' : '거절 처리되었습니다.');
  } catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    set_flash('error', '처리 중 오류가 발생했습니다: '.$e->getMessage());
  }
  redirect('/admin/partners.php'.(isset($_GET['status'])?'?status='.urlencode($_GET['status']):''));
  exit;
}

// ----- 검색/필터/페이징 -----
$q        = trim($_GET['q'] ?? '');
$status   = $_GET['status'] ?? 'all'; // all|pending|approved|rejected
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;

$where = ['1=1'];
$params = [];
if ($q !== '') {
  $where[] = '(p.name LIKE :q OR u.email LIKE :q)';
  $params[':q'] = '%'.$q.'%';
}
if (in_array($status, ['pending','approved','rejected'], true)) {
  $where[] = 'p.status = :status';
  $params[':status'] = $status;
}
$whereSql = implode(' AND ', $where);

// 총 개수
$sqlCount = "SELECT COUNT(*)
             FROM partners p
             JOIN users u ON u.id = p.user_id
             WHERE $whereSql";
$stc = $pdo->prepare($sqlCount);
$stc->execute($params);
$total = (int)$stc->fetchColumn();

$total_pages = max(1, (int)ceil($total / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// 목록
$sqlList = "SELECT 
              p.id, p.user_id, p.name, p.contact_email, p.status, p.biz_doc_url, p.created_at,
              u.email AS user_email, u.name AS user_name
            FROM partners p
            JOIN users u ON u.id = p.user_id
            WHERE $whereSql
            ORDER BY 
              CASE p.status 
                WHEN 'pending' THEN 0
                WHEN 'approved' THEN 1
                WHEN 'rejected' THEN 2
                ELSE 3
              END,
              p.id DESC
            LIMIT :limit OFFSET :offset";
$st = $pdo->prepare($sqlList);
foreach ($params as $k=>$v) $st->bindValue($k,$v, PDO::PARAM_STR);
$st->bindValue(':limit', $per_page, PDO::PARAM_INT);
$st->bindValue(':offset',$offset,   PDO::PARAM_INT);
$st->execute();
$rows = $st->fetchAll();

function badge_status($s) {
  switch ($s) {
    case 'approved': return '<span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs">승인</span>';
    case 'pending':  return '<span class="inline-flex items-center rounded-full bg-amber-100 text-amber-700 px-2 py-0.5 text-xs">대기</span>';
    case 'rejected': return '<span class="inline-flex items-center rounded-full bg-rose-100 text-rose-700 px-2 py-0.5 text-xs">거절</span>';
    default:         return '<span class="inline-flex items-center rounded-full bg-gray-100 text-gray-700 px-2 py-0.5 text-xs">'.h($s).'</span>';
  }
}
function qp(array $override=[]): string {
  $merged = array_merge($_GET, $override);
  return '?'.http_build_query($merged);
}

require_once __DIR__ . '/../inc/header.php';
?>

<section class="mb-6">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">파트너 승인 관리</h1>
      <p class="text-sm text-gray-500 mt-1">신청 파트너를 승인/거절 처리하세요.</p>
    </div>
    <a href="/admin/index.php" class="text-sm underline">← 대시보드</a>
  </div>
</section>

<!-- 검색/필터 -->
<section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4 mb-6">
  <form class="grid gap-3 sm:grid-cols-[1fr_auto_auto] items-center" method="get" action="/admin/partners.php">
    <input type="text" name="q" value="<?= h($q) ?>"
           placeholder="파트너명/이메일 검색"
           class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
    <select name="status" class="rounded-xl border px-3 py-2 text-sm">
      <option value="all"      <?= $status==='all'?'selected':''; ?>>상태: 전체</option>
      <option value="pending"  <?= $status==='pending'?'selected':''; ?>>대기</option>
      <option value="approved" <?= $status==='approved'?'selected':''; ?>>승인</option>
      <option value="rejected" <?= $status==='rejected'?'selected':''; ?>>거절</option>
    </select>
    <button class="rounded-xl border px-4 py-2 text-sm hover:bg-gray-50">검색</button>
  </form>
</section>

<!-- 목록 -->
<section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100">
  <div class="px-4 py-3 flex items-center justify-between">
    <div class="text-sm text-gray-500">총 <?= number_format($total) ?>건</div>
    <?php if ($total_pages>1): ?>
      <div class="text-sm text-gray-500">페이지 <?= number_format($page) ?> / <?= number_format($total_pages) ?></div>
    <?php endif; ?>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead>
        <tr class="text-left text-gray-500">
          <th class="py-2 pl-4 pr-3">ID</th>
          <th class="py-2 pr-3">파트너명</th>
          <th class="py-2 pr-3">회원 이메일</th>
          <th class="py-2 pr-3">연락 이메일</th>
          <th class="py-2 pr-3">서류</th>
          <th class="py-2 pr-3">상태</th>
          <th class="py-2 pr-4 text-right">액션</th>
        </tr>
      </thead>
      <tbody class="divide-y">
        <?php if (empty($rows)): ?>
          <tr><td colspan="7" class="py-8 text-center text-gray-500">결과가 없습니다.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <tr class="hover:bg-gray-50">
              <td class="py-2 pl-4 pr-3 font-medium">#<?= (int)$r['id'] ?></td>
              <td class="py-2 pr-3">
                <div class="max-w-[260px] truncate font-medium"><?= h($r['name'] ?: '-') ?></div>
                <div class="text-[11px] text-gray-400">신청일: <?= h(date('Y.m.d H:i', strtotime($r['created_at']))) ?></div>
              </td>
              <td class="py-2 pr-3">
                <div class="max-w-[260px] truncate"><?= h($r['user_email']) ?></div>
              </td>
              <td class="py-2 pr-3">
                <div class="max-w-[220px] truncate"><?= h($r['contact_email'] ?: '-') ?></div>
              </td>
              <td class="py-2 pr-3">
                <?php if (!empty($r['biz_doc_url'])): ?>
                  <a href="<?= h($r['biz_doc_url']) ?>" target="_blank" class="text-indigo-600 hover:underline">열기</a>
                <?php else: ?>
                  <span class="text-gray-400">-</span>
                <?php endif; ?>
              </td>
              <td class="py-2 pr-3"><?= badge_status($r['status']) ?></td>
              <td class="py-2 pr-4">
                <div class="flex items-center justify-end gap-2">
                  <!-- 승인 -->
                  <form method="post" action="<?= qp() ?>" onsubmit="return confirm('승인 처리할까요?');">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="approve">
                    <button class="rounded-lg border px-3 py-1.5 text-xs hover:bg-gray-50"
                            <?= $r['status']==='approved' ? 'disabled class="opacity-40 rounded-lg border px-3 py-1.5 text-xs"' : '' ?>>
                      승인
                    </button>
                  </form>

                  <!-- 거절 -->
                  <form method="post" action="<?= qp() ?>" onsubmit="return confirm('거절 처리할까요?');">
                    <?= csrf_input() ?>
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <input type="hidden" name="action" value="reject">
                    <button class="rounded-lg border px-3 py-1.5 text-xs hover:bg-gray-50"
                            <?= $r['status']==='rejected' ? 'disabled class="opacity-40 rounded-lg border px-3 py-1.5 text-xs"' : '' ?>>
                      거절
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- 페이징 -->
  <?php if ($total_pages>1): ?>
    <div class="px-4 py-3 flex items-center justify-between">
      <a class="rounded-lg border px-3 py-2 text-sm <?= $page<=1?'pointer-events-none opacity-40':''; ?>"
         href="<?= $page<=1 ? 'javascript:void(0)' : qp(['page'=>$page-1]) ?>">‹ 이전</a>
      <div class="text-sm text-gray-500">Page <?= number_format($page) ?> / <?= number_format($total_pages) ?></div>
      <a class="rounded-lg border px-3 py-2 text-sm <?= $page>=$total_pages?'pointer-events-none opacity-40':''; ?>"
         href="<?= $page>=$total_pages ? 'javascript:void(0)' : qp(['page'=>$page+1]) ?>">다음 ›</a>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>