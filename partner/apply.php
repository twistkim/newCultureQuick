<?php
require_once __DIR__ . '/../inc/header.php';
require_login(); // 로그인 사용자만 접근

// 이미 파트너인지 확인
$stmt = $pdo->prepare('SELECT status, biz_doc_url FROM partners WHERE user_id=? LIMIT 1');
$stmt->execute([ user()['id'] ]);
$partner = $stmt->fetch();

if ($partner && $partner['status']==='approved') {
  set_flash('info','이미 승인된 파트너입니다.');
  redirect('/partner/index.php');
}
?>
<section class="py-8">
  <div class="max-w-3xl mx-auto space-y-6">
    <h1 class="text-2xl font-extrabold">파트너 신청</h1>

    <?php if ($partner && $partner['status']==='pending'): ?>
      <div class="rounded-lg bg-yellow-50 border border-yellow-200 p-4 text-yellow-800">
        이미 파트너 신청이 접수되어 있습니다. 관리자의 승인을 기다려주세요.
      </div>
    <?php elseif ($partner && $partner['status']==='rejected'): ?>
      <div class="rounded-lg bg-rose-50 border border-rose-200 p-4 text-rose-800">
        이전 신청이 반려되었습니다. 정보를 수정해 다시 신청할 수 있습니다.
      </div>
    <?php endif; ?>

    <form method="post" action="/api/partner_apply.php" enctype="multipart/form-data" class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6 space-y-4">
      <?= csrf_input() ?>

      <div>
        <label class="block text-sm font-medium">업체명</label>
        <input name="name" required class="mt-1 w-full rounded-xl border px-3 py-2" value="<?= h($partner['name'] ?? '') ?>">
      </div>

      <div>
        <label class="block text-sm font-medium">연락 이메일</label>
        <input name="contact_email" type="email" required class="mt-1 w-full rounded-xl border px-3 py-2" value="<?= h($partner['contact_email'] ?? user()['email']) ?>">
      </div>

      <div>
        <label class="block text-sm font-medium">사업자 서류 업로드</label>
        <input type="file" name="biz_doc" accept=".jpg,.jpeg,.png,.pdf" class="mt-1 block w-full border rounded-lg p-2">
        <?php if (!empty($partner['biz_doc_url'])): ?>
          <p class="text-xs text-gray-500 mt-1">현재 등록된 파일: <a href="<?= h($partner['biz_doc_url']) ?>" target="_blank" class="text-indigo-600 hover:underline">보기</a></p>
        <?php endif; ?>
      </div>

      <button class="rounded-xl bg-indigo-600 text-white px-5 py-2.5 font-semibold hover:bg-indigo-700">신청 제출</button>
    </form>
  </div>
</section>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>