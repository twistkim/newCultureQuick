<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_admin();

// 검색 & 필터
$q        = trim($_GET['q'] ?? '');
$status   = $_GET['status'] ?? 'all';
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;

// WHERE 동적 구성 (PHP 7 호환 & 안전)
$where  = [];
$params = [];

if ($q !== '') {
  // 숫자만 들어왔을 때만 주문번호 검색을 포함
  if (ctype_digit($q)) {
    $where[] = '(u.email LIKE :q OR o.id = :qid)';
    $params[':q']   = "%{$q}%";
    $params[':qid'] = (int)$q;
  } else {
    $where[] = '(u.email LIKE :q)';
    $params[':q'] = "%{$q}%";
  }
}
if (in_array($status, ['pending','paid','cancelled'], true)) {
  $where[] = 'o.status = :status';
  $params[':status'] = $status;
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

// 총 개수
$stc = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN users u ON u.id=o.user_id $whereSql");
$stc->execute($params);
$total = (int)$stc->fetchColumn();

$total_pages = max(1, (int)ceil($total / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// 목록
$sql = "SELECT o.id, o.user_id, o.total_amount, o.status, o.created_at, u.email
        FROM orders o
        JOIN users u ON u.id=o.user_id
        $whereSql
        ORDER BY o.id DESC
        LIMIT :limit OFFSET :offset";
$st = $pdo->prepare($sql);
foreach ($params as $k=>$v) {
  $st->bindValue($k, $v);
}
$st->bindValue(':limit',  (int)$per_page, PDO::PARAM_INT);
$st->bindValue(':offset', (int)$offset,   PDO::PARAM_INT);
$st->execute();
$rows = $st->fetchAll();

// PHP 7 호환 상태 배지
function badge_order($s) {
  switch ($s) {
    case 'pending':
      return '<span class="rounded-full bg-amber-100 text-amber-700 px-2 py-0.5 text-xs">입금대기</span>';
    case 'paid':
      return '<span class="rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs">입금확인</span>';
    case 'cancelled':
      return '<span class="rounded-full bg-gray-200 text-gray-700 px-2 py-0.5 text-xs">취소</span>';
    default:
      return '<span class="rounded-full bg-gray-100 text-gray-600 px-2 py-0.5 text-xs">'.h($s).'</span>';
  }
}
function qp(array $o=[]){ $m=array_merge($_GET,$o); return '?'.http_build_query($m); }

require_once __DIR__ . '/../inc/header.php';
?>

<section class="mb-6">
  <div class="flex items-center justify-between">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold">주문 관리</h1>
      <p class="text-sm text-gray-500 mt-1">주문 상태를 확인하거나 변경할 수 있습니다.</p>
    </div>
    <a href="/admin/index.php" class="text-sm underline">← 대시보드</a>
  </div>
</section>

<section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4 mb-6">
  <form class="grid gap-3 sm:grid-cols-[1fr_auto_auto] items-center" method="get">
    <input type="text" name="q" value="<?= h($q) ?>" placeholder="주문번호 또는 이메일 검색"
           class="rounded-xl border px-3 py-2 text-sm focus:ring-2 focus:ring-indigo-500">
    <select name="status" class="rounded-xl border px-3 py-2 text-sm">
      <option value="all"      <?= $status==='all'?'selected':''; ?>>전체</option>
      <option value="pending"  <?= $status==='pending'?'selected':''; ?>>입금대기</option>
      <option value="paid"     <?= $status==='paid'?'selected':''; ?>>입금확인</option>
      <option value="cancelled"<?= $status==='cancelled'?'selected':''; ?>>취소</option>
    </select>
    <button class="rounded-xl border px-4 py-2 text-sm hover:bg-gray-50">검색</button>
  </form>
</section>

<section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100">
  <div class="px-4 py-3 flex items-center justify-between">
    <div class="text-sm text-gray-500">총 <?= number_format($total) ?>건</div>
    <?php if ($total_pages>1): ?>
      <div class="text-sm text-gray-500">페이지 <?= $page ?> / <?= $total_pages ?></div>
    <?php endif; ?>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead>
        <tr class="text-left text-gray-500 border-b">
          <th class="py-2 pl-4 pr-3">주문번호</th>
          <th class="py-2 pr-3">회원 이메일</th>
          <th class="py-2 pr-3">합계</th>
          <th class="py-2 pr-3">상태</th>
          <th class="py-2 pr-4 text-right">주문일</th>
        </tr>
      </thead>
      <tbody class="divide-y">
        <?php if (empty($rows)): ?>
          <tr><td colspan="5" class="py-8 text-center text-gray-500">주문이 없습니다.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <tr class="hover:bg-gray-50">
              <td class="py-2 pl-4 pr-3 font-medium">
                <a href="/admin/order_view.php?id=<?= (int)$r['id'] ?>" class="text-indigo-600 hover:underline">#<?= (int)$r['id'] ?></a>
              </td>
              <td class="py-2 pr-3"><?= h($r['email']) ?></td>
              <td class="py-2 pr-3"><?= format_price((int)$r['total_amount']) ?></td>
              <td class="py-2 pr-3"><?= badge_order($r['status']) ?></td>
              <td class="py-2 pr-4 text-right text-gray-500"><?= h(date('Y.m.d H:i', strtotime($r['created_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($total_pages>1): ?>
    <div class="px-4 py-3 flex items-center justify-between">
      <a href="<?= $page<=1?'#':qp(['page'=>$page-1]) ?>" class="rounded-lg border px-3 py-2 text-sm <?= $page<=1?'opacity-40 pointer-events-none':'' ?>">‹ 이전</a>
      <div class="text-sm text-gray-500">Page <?= $page ?>/<?= $total_pages ?></div>
      <a href="<?= $page>=$total_pages?'#':qp(['page'=>$page+1]) ?>" class="rounded-lg border px-3 py-2 text-sm <?= $page>=$total_pages?'opacity-40 pointer-events-none':'' ?>">다음 ›</a>
    </div>
  <?php endif; ?>
</section>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>