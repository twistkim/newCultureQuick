<?php require_once __DIR__ . '/inc/header.php'; ?>

<?php
// ---------- 파라미터 파싱 ----------
$q        = trim($_GET['q'] ?? '');             // 제목/장소 통합 검색
$sort     = $_GET['sort'] ?? 'latest';          // 정렬: latest (기본)
$page     = max(1, (int)($_GET['page'] ?? 1));  // 페이지
$per_page = 12;

// ---------- 조건/정렬 구성 ----------
$conds = ["is_active=1", "admin_hide=0"];
$params = [];

if ($q !== '') {
  $conds[]        = "(title LIKE :kw OR venue LIKE :kw)";
  $params[':kw']  = '%' . $q . '%';
}

$order_by = "created_at DESC";
if ($sort === 'oldest')  $order_by = "created_at ASC";
if ($sort === 'title')   $order_by = "title ASC";

// ---------- 카운트 ----------
$sql_count = "SELECT COUNT(*) FROM shows WHERE " . implode(' AND ', $conds);
$stmt = $pdo->prepare($sql_count);
$stmt->execute($params);
$total = (int)$stmt->fetchColumn();

$total_pages = max(1, (int)ceil($total / $per_page));
if ($page > $total_pages) $page = $total_pages;
$offset = ($page - 1) * $per_page;

// ---------- 데이터 조회 ----------
$sql = "SELECT id, title, poster_url, venue, created_at
        FROM shows
        WHERE " . implode(' AND ', $conds) . "
        ORDER BY {$order_by}
        LIMIT :limit OFFSET :offset";

$stmt = $pdo->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit',  $per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$rows = $stmt->fetchAll();

// ---------- 쿼리스트링 유지 ----------
function qp(array $override = []): string {
  $keep = $_GET;
  unset($keep['page']); // 페이징 전환 시 page는 새로 설정
  $merged = array_merge($keep, $override);
  return '?' . http_build_query($merged);
}
?>

<section class="mb-8">
  <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
    <!-- 제목 -->
    <div>
      <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">공연목록</h1>
      <p class="text-gray-500 mt-1 text-sm">총 <?= number_format($total) ?>건</p>
    </div>

    <!-- 검색/정렬 폼 -->
    <form method="get" class="w-full md:w-auto">
      <div class="flex flex-col sm:flex-row gap-3 sm:items-center">
        <div class="relative flex-1 min-w-[220px]">
          <input type="text" name="q" value="<?= h($q) ?>"
                 placeholder="제목·장소로 검색"
                 class="w-full rounded-xl border px-4 py-2.5 pr-9 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"/>
          <div class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-gray-400">
            🔍
          </div>
        </div>

        <select name="sort" class="rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
          <option value="latest" <?= $sort==='latest'?'selected':''; ?>>최신순</option>
          <option value="oldest" <?= $sort==='oldest'?'selected':''; ?>>오래된순</option>
          <option value="title"  <?= $sort==='title'?'selected':''; ?>>제목순</option>
        </select>

        <button class="rounded-xl bg-indigo-600 text-white px-5 py-2 text-sm font-semibold hover:bg-indigo-700">
          검색
        </button>
      </div>
    </form>
  </div>
</section>

<!-- 카드 리스트 -->
<section>
  <?php if (empty($rows)): ?>
    <div class="rounded-2xl border bg-white p-10 text-center text-gray-500">
      조건에 맞는 공연이 없습니다.
      <div class="mt-3">
        <a href="/catalog.php" class="text-indigo-600 hover:underline text-sm">전체보기로 돌아가기</a>
      </div>
    </div>
  <?php else: ?>
    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
      <?php foreach ($rows as $show): ?>
        <div class="bg-white rounded-2xl shadow-sm hover:shadow-md transition overflow-hidden">
          <a href="/show.php?id=<?= (int)$show['id'] ?>">
            <img
              src="<?= h($show['poster_url'] ?: '/assets/no_image.webp') ?>"
              alt="<?= h($show['title']) ?>"
              class="w-full h-64 object-cover" />
            <div class="p-4">
              <h3 class="font-semibold text-lg mb-1 line-clamp-1"><?= h($show['title']) ?></h3>
              <p class="text-sm text-gray-500 line-clamp-1"><?= h($show['venue']) ?></p>
              <p class="text-xs text-gray-400 mt-2"><?= h(date('Y.m.d', strtotime($show['created_at']))) ?></p>
            </div>
          </a>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- 페이징 -->
<?php if ($total_pages > 1): ?>
  <nav class="mt-10 flex items-center justify-between">
    <!-- Prev -->
    <a
      class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm <?= $page<=1?'pointer-events-none opacity-40':''; ?>"
      href="<?= $page<=1 ? 'javascript:void(0)' : qp(['page'=>$page-1]) ?>">
      ‹ 이전
    </a>

    <!-- Page numbers (간단 표시) -->
    <div class="flex items-center gap-1">
      <?php
      // 페이지 버튼: 현재 페이지 주변 2칸만 (… 생략)
      $window = 2;
      $start = max(1, $page - $window);
      $end   = min($total_pages, $page + $window);

      if ($start > 1) {
        echo '<a class="px-3 py-2 rounded-lg text-sm hover:bg-gray-100" href="'.qp(['page'=>1]).'">1</a>';
        if ($start > 2) echo '<span class="px-2 text-gray-400">…</span>';
      }

      for ($p = $start; $p <= $end; $p++) {
        if ($p == $page) {
          echo '<span class="px-3 py-2 rounded-lg text-sm bg-indigo-600 text-white">'.$p.'</span>';
        } else {
          echo '<a class="px-3 py-2 rounded-lg text-sm hover:bg-gray-100" href="'.qp(['page'=>$p]).'">'.$p.'</a>';
        }
      }

      if ($end < $total_pages) {
        if ($end < $total_pages - 1) echo '<span class="px-2 text-gray-400">…</span>';
        echo '<a class="px-3 py-2 rounded-lg text-sm hover:bg-gray-100" href="'.qp(['page'=>$total_pages]).'">'.$total_pages.'</a>';
      }
      ?>
    </div>

    <!-- Next -->
    <a
      class="inline-flex items-center gap-2 rounded-lg border px-3 py-2 text-sm <?= $page>=$total_pages?'pointer-events-none opacity-40':''; ?>"
      href="<?= $page>=$total_pages ? 'javascript:void(0)' : qp(['page'=>$page+1]) ?>">
      다음 ›
    </a>
  </nav>
<?php endif; ?>

<?php require_once __DIR__ . '/inc/footer.php'; ?>