<?php
require_once __DIR__ . '/../inc/_bootstrap.php';
require_admin();
require_once __DIR__ . '/../inc/csrf.php';

// --- 검색/필터 파라미터 ---
$q        = trim($_GET['q'] ?? '');
$hide     = $_GET['hide'] ?? 'all'; // all | visible | hidden
$page     = max(1, (int)($_GET['page'] ?? 1));
$per_page = 20;

// --- WHERE 절 구성 ---
$where = ['1=1'];
$params = [];
if ($q !== '') {
  $where[] = '(s.title LIKE :q OR s.venue LIKE :q)';
  $params[':q'] = '%'.$q.'%';
}
if ($hide === 'visible') {
  $where[] = 's.admin_hide = 0';
} elseif ($hide === 'hidden') {
  $where[] = 's.admin_hide = 1';
}
$whereSql = implode(' AND ', $where);

// --- 총 개수 ---
$sqlCount = "SELECT COUNT(*) 
             FROM shows s
             LEFT JOIN partners p ON p.id = s.partner_id
             WHERE $whereSql";
$stc = $pdo->prepare($sqlCount);
$stc->execute($params);
$total = (int)$stc->fetchColumn();

$total_pages = max(1, (int)ceil($total / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// --- 목록 조회 ---
$sqlList = "SELECT 
              s.id, s.title, s.venue, s.is_active, s.admin_hide, s.created_at,
              p.name AS partner_name, p.id AS partner_id
            FROM shows s
            LEFT JOIN partners p ON p.id = s.partner_id
            WHERE $whereSql
            ORDER BY s.id DESC
            LIMIT :limit OFFSET :offset";
$st = $pdo->prepare($sqlList);
foreach ($params as $k => $v) $st->bindValue($k, $v, PDO::PARAM_STR);
$st->bindValue(':limit',  $per_page, PDO::PARAM_INT);
$st->bindValue(':offset', $offset, PDO::PARAM_INT);
$st->execute();
$rows = $st->fetchAll();

// --- 헬퍼 ---
function badge_active($v){
  return $v ? '<span class="inline-flex items-center rounded-full bg-emerald-100 text-emerald-700 px-2 py-0.5 text-xs">노출</span>'
            : '<span class="inline-flex items-center rounded-full bg-gray-200 text-gray-700 px-2 py-0.5 text-xs">비노출</span>';
}
function badge_hidden($v){
  return $v ? '<span class="inline-flex items-center rounded-full bg-rose-100 text-rose-700 px-2 py-0.5 text-xs">관리자 숨김</span>'
            : '<span class="inline-flex items-center rounded-full bg-indigo-100 text-indigo-700 px-2 py-0.5 text-xs">표시중</span>';
}
function qp(array $override = []){
  $merged = array_merge($_GET, $override);
  return '?'.http_build_query($merged);
}

require_once __DIR__ . '/../inc/header.php';
?>

<section class="mb-6">
  <div class="flex items-center justify-between gap-4">
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">공연 관리</h1>
      <p class="text-sm text-gray-500 mt-1">전체 공연 목록과 <b>관리자 숨김</b> 토글</p>
    </div>
    <a href="/admin/shows_new.php" class="rounded-xl bg-indigo-600 text-white px-4 py-2 text-sm font-semibold hover:bg-indigo-700">
      + 공연 등록
    </a>
  </div>
</section>

<!-- 검색/필터 -->
<section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4 mb-6">
  <form class="grid gap-3 sm:grid-cols-[1fr_auto_auto] items-center" method="get" action="/admin/shows_list.php">
    <input type="text" name="q" value="<?= h($q) ?>"
           placeholder="제목/장소 검색"
           class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
           autocomplete="off">
    <select name="hide" class="rounded-xl border px-3 py-2 text-sm">
      <option value="all"    <?= $hide==='all'?'selected':''; ?>>숨김 필터: 전체</option>
      <option value="visible"<?= $hide==='visible'?'selected':''; ?>>표시중만</option>
      <option value="hidden" <?= $hide==='hidden'?'selected':''; ?>>숨김만</option>
    </select>
    <button class="rounded-xl border px-4 py-2 text-sm hover:bg-gray-50">검색</button>
  </form>
</section>

<!-- 목록 -->
<section class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100">
  <div class="px-4 py-3 flex items-center justify-between">
    <div class="text-sm text-gray-500">총 <?= number_format($total) ?>건</div>
    <?php if ($total_pages > 1): ?>
      <div class="text-sm text-gray-500">페이지 <?= number_format($page) ?> / <?= number_format($total_pages) ?></div>
    <?php endif; ?>
  </div>

  <div class="overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead>
        <tr class="text-left text-gray-500">
          <th class="py-2 pl-4 pr-3">ID</th>
          <th class="py-2 pr-3">제목</th>
          <th class="py-2 pr-3">파트너</th>
          <th class="py-2 pr-3">노출</th>
          <th class="py-2 pr-3">관리자 숨김</th>
          <th class="py-2 pr-3">생성일</th>
          <th class="py-2 pr-4 text-right">액션</th>
        </tr>
      </thead>
      <tbody class="divide-y">
        <?php if (empty($rows)): ?>
          <tr><td colspan="7" class="py-8 text-center text-gray-500">검색 결과가 없습니다.</td></tr>
        <?php else: ?>
          <?php foreach ($rows as $r): ?>
            <tr id="row-<?= (int)$r['id'] ?>" class="hover:bg-gray-50">
              <td class="py-2 pl-4 pr-3 font-medium">#<?= (int)$r['id'] ?></td>
              <td class="py-2 pr-3">
                <div class="max-w-[360px] truncate">
                  <a class="hover:underline" href="/show.php?id=<?= (int)$r['id'] ?>" target="_blank"><?= h($r['title']) ?></a>
                </div>
                <div class="text-[11px] text-gray-400 line-clamp-1"><?= h($r['venue'] ?: '-') ?></div>
              </td>
              <td class="py-2 pr-3">
                <?php if ($r['partner_id']): ?>
                  <span class="text-gray-700"><?= h($r['partner_name'] ?: '파트너#'.(int)$r['partner_id']) ?></span>
                <?php else: ?>
                  <span class="text-gray-400">-</span>
                <?php endif; ?>
              </td>
              <td class="py-2 pr-3">
                <?= badge_active((int)$r['is_active']); ?>
              </td>
              <td class="py-2 pr-3">
                <div class="flex items-center gap-2">
                  <span class="hidden sm:inline" id="badge-<?= (int)$r['id'] ?>"><?= badge_hidden((int)$r['admin_hide']); ?></span>

                  <!-- 토글 스위치 -->
                  <label class="inline-flex items-center cursor-pointer select-none">
                    <input type="checkbox"
                           class="peer sr-only"
                           data-id="<?= (int)$r['id'] ?>"
                           <?= ((int)$r['admin_hide']===1)?'checked':''; ?>>
                    <span class="h-5 w-9 rounded-full bg-gray-300 peer-checked:bg-rose-500 relative transition-colors">
                      <span class="absolute left-0.5 top-0.5 h-4 w-4 rounded-full bg-white transition-all peer-checked:translate-x-4"></span>
                    </span>
                  </label>
                </div>
              </td>
              <td class="py-2 pr-3 text-gray-500"><?= h(date('Y.m.d H:i', strtotime($r['created_at']))) ?></td>
              <td class="py-2 pr-4 text-right">
                <a href="/admin/shows_edit.php?id=<?= (int)$r['id'] ?>" class="text-indigo-600 hover:underline">수정</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <!-- 페이징 -->
  <?php if ($total_pages > 1): ?>
    <div class="px-4 py-3 flex items-center justify-between">
      <a class="rounded-lg border px-3 py-2 text-sm <?= $page<=1?'pointer-events-none opacity-40':''; ?>"
         href="<?= $page<=1 ? 'javascript:void(0)' : qp(['page'=>$page-1]) ?>">‹ 이전</a>
      <div class="text-sm text-gray-500">Page <?= number_format($page) ?> / <?= number_format($total_pages) ?></div>
      <a class="rounded-lg border px-3 py-2 text-sm <?= $page>=$total_pages?'pointer-events-none opacity-40':''; ?>"
         href="<?= $page>=$total_pages ? 'javascript:void(0)' : qp(['page'=>$page+1]) ?>">다음 ›</a>
    </div>
  <?php endif; ?>
</section>

<!-- CSRF 토큰 주입 -->
<input type="hidden" id="csrf_token" value="<?= h(csrf_token()) ?>">

<script>
const csrfToken = document.getElementById('csrf_token').value;

// 토글 바인딩 (명시적 값 전달 + 로딩 가드)
document.querySelectorAll('input[type="checkbox"][data-id]').forEach(chk=>{
  let busy = false;
  chk.addEventListener('change', async ()=>{
    if (busy) return;
    busy = true;

    const id = parseInt(chk.dataset.id, 10);
    const desired = chk.checked ? 1 : 0;  // 서버에 명시적으로 전달
    const prevChecked = !chk.checked;     // 실패 시 되돌릴 값

    // 간단 로딩 상태
    const row = document.getElementById('row-'+id);
    if (row) row.classList.add('opacity-60');

    try {
      const res = await fetch('/api/admin/show_toggle_hide.php', {
        method: 'POST',
        headers: {'Content-Type':'application/json'},
        body: JSON.stringify({ id, value: desired, csrf_token: csrfToken })
      });
      const data = await res.json();
      if (!data.ok) throw new Error(data.message || '토글 실패');

      // 뱃지 갱신
      const badge = document.getElementById('badge-'+id);
      if (badge) {
        badge.innerHTML = (data.admin_hide===1)
          ? '<span class="inline-flex items-center rounded-full bg-rose-100 text-rose-700 px-2 py-0.5 text-xs">관리자 숨김</span>'
          : '<span class="inline-flex items-center rounded-full bg-indigo-100 text-indigo-700 px-2 py-0.5 text-xs">표시중</span>';
      }
    } catch (e) {
      alert(e.message || '오류가 발생했습니다.');
      chk.checked = prevChecked; // 되돌리기
    } finally {
      if (row) row.classList.remove('opacity-60');
      busy = false;
    }
  });
});
</script>

<?php require_once __DIR__ . '/../inc/footer.php'; ?>