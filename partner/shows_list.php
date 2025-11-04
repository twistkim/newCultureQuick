<?php
require_once __DIR__ . '/../inc/header.php';
require_partner();

$st = $pdo->prepare("SELECT id FROM partners WHERE user_id=? AND status='approved' LIMIT 1");
$st->execute([ user()['id'] ]);
$my_partner_id = (int)$st->fetchColumn();

$stmt = $pdo->prepare("SELECT id, title, venue, is_active, admin_hide, created_at
                       FROM shows
                       WHERE partner_id=?
                       ORDER BY id DESC");
$stmt->execute([$my_partner_id]);
$rows = $stmt->fetchAll();
?>
<section class="py-8">
  <div class="max-w-5xl mx-auto space-y-4">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-extrabold">내 공연 목록</h1>
      <a href="/partner/shows_new.php" class="rounded-xl bg-indigo-600 text-white px-4 py-2 font-semibold hover:bg-indigo-700">공연 등록</a>
    </div>

    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-3 py-2 text-left">제목</th>
            <th class="px-3 py-2 text-left">장소</th>
            <th class="px-3 py-2 text-center w-24">노출</th>
            <th class="px-3 py-2 text-center w-24">관리자 숨김</th>
            <th class="px-3 py-2 w-36"></th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($rows)): ?>
            <tr><td colspan="5" class="px-3 py-6 text-center text-gray-500">등록된 공연이 없습니다.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr class="border-t">
              <td class="px-3 py-2 font-medium"><?= h($r['title']) ?></td>
              <td class="px-3 py-2 text-gray-600"><?= h($r['venue']) ?></td>
              <td class="px-3 py-2 text-center"><?= $r['is_active'] ? 'ON' : 'OFF' ?></td>
              <td class="px-3 py-2 text-center"><?= $r['admin_hide'] ? 'Y' : '-' ?></td>
              <td class="px-3 py-2 text-right">
                <a class="text-indigo-600 hover:underline" href="/partner/shows_edit.php?id=<?= (int)$r['id'] ?>">수정</a>
              </td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>