<?php
require_once __DIR__ . '/../inc/header.php';
require_partner();
?>
<section class="py-8">
  <div class="max-w-3xl mx-auto space-y-6">
    <h1 class="text-2xl font-extrabold">공연 등록</h1>

    <form id="frm" class="space-y-4" method="post" enctype="multipart/form-data" action="/api/shows/save.php">
      <?= csrf_input() ?>
      <input type="hidden" name="is_partner_mode" value="1"><!-- API에서 로그인 파트너를 partner_id로 사용 -->

      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4 space-y-3">
        <div>
          <label class="block text-sm font-medium">제목</label>
          <input name="title" required class="mt-1 w-full rounded-xl border px-3 py-2" />
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
          <label class="block">
            <span class="text-sm font-medium">장소</span>
            <input name="venue" class="mt-1 w-full rounded-xl border px-3 py-2" />
          </label>
          <label class="block">
            <span class="text-sm font-medium">연령</span>
            <input name="age_limit" class="mt-1 w-full rounded-xl border px-3 py-2" placeholder="만 12세 이상" />
          </label>
        </div>
        <div class="grid sm:grid-cols-2 gap-3">
          <label class="block">
            <span class="text-sm font-medium">러닝타임</span>
            <input name="running_time" class="mt-1 w-full rounded-xl border px-3 py-2" placeholder="90분" />
          </label>
          <label class="inline-flex items-center gap-2 mt-6">
            <input type="checkbox" name="is_active" value="1" class="rounded">
            <span class="text-sm">노출(활성)</span>
          </label>
        </div>
      </div>

      <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-4 space-y-3">
        <label class="block">
          <span class="text-sm font-medium">포스터 이미지</span>
          <input type="file" name="poster" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full" />
        </label>
        <label class="block">
          <span class="text-sm font-medium">상세 이미지</span>
          <input type="file" name="detail_image" accept=".jpg,.jpeg,.png,.webp" class="mt-1 block w-full" />
        </label>
      </div>

      <div class="flex items-center gap-2">
        <button id="btnSave" type="button" class="rounded-xl bg-indigo-600 text-white px-5 py-2.5 font-semibold hover:bg-indigo-700">저장</button>
        <a href="/partner/shows_list.php" class="text-sm text-gray-600 hover:underline">목록</a>
      </div>
    </form>
    <script>
    (function(){
      const frm = document.getElementById('frm');
      const btn = document.getElementById('btnSave');
      if (!frm || !btn) return;
      let saving = false;

      btn.addEventListener('click', async ()=>{
        if (saving) return;
        saving = true;
        btn.disabled = true;
        const prev = btn.textContent;
        btn.textContent = '저장 중...';

        try {
          const fd = new FormData(frm);
          const res = await fetch('/api/shows/save.php', { method:'POST', body: fd });
          const data = await res.json().catch(()=>null);
          if (!data || !data.ok) {
            throw new Error((data && data.message) ? data.message : '저장에 실패했습니다.');
          }
          // ✅ 저장 성공 → 편집 페이지로 이동
          window.location.href = '/partner/shows_edit.php?id=' + encodeURIComponent(data.id);
        } catch (err) {
          alert(err.message || '서버 오류가 발생했습니다.');
        } finally {
          saving = false;
          btn.disabled = false;
          btn.textContent = prev;
        }
      });
    })();
    </script>
  </div>
</section>
<?php require_once __DIR__ . '/../inc/footer.php'; ?>