<?php // 공용 푸터 ?>
  </main>

  <footer class="mt-12 border-t bg-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-10">
      <div class="grid gap-10 md:grid-cols-12">
        <!-- Left: 고객센터 -->
        <div class="md:col-span-4">
          <div class="text-sm text-gray-900 font-semibold flex items-center gap-2">
            <span>고객센터</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-4 h-4 text-gray-400"><path fill-rule="evenodd" d="M8.22 4.72a.75.75 0 011.06 0l5.5 5.5a.75.75 0 010 1.06l-5.5 5.5a.75.75 0 11-1.06-1.06L13.94 11 8.22 5.78a.75.75 0 010-1.06z" clip-rule="evenodd"/></svg>
          </div>
          <div class="mt-3 text-3xl font-extrabold tracking-tight">1599-3089</div>
          <p class="mt-2 text-sm text-gray-500">월–금 10:00–18:00 <span class="text-xs">(주말·공휴일 휴무)</span></p>
          <div class="mt-5">
            <a href="/" class="inline-flex items-center gap-2 text-gray-700">
              <img src="/assets/img/logo-mini.svg" onerror="this.style.display='none'" alt="컬쳐퀵" class="h-6">
              <span class="sr-only">컬쳐퀵</span>
            </a>
          </div>
        </div>

        <!-- Middle: 링크 -->
        <div class="md:col-span-3">
          <ul class="space-y-3 text-sm">
            <li><a href="/about.php" class="hover:text-gray-900 text-gray-600">회사소개</a></li>
            <li><a href="/terms.php" class="hover:text-gray-900 text-gray-600">이용약관</a></li>
            <li><a href="/privacy.php" class="hover:text-gray-900 text-gray-600">개인정보처리방침</a></li>
            <li><a href="/partner/apply.php" class="text-rose-600 font-semibold hover:text-rose-700">제휴문의</a></li>
            <li><a href="/partner/index.php" class="hover:text-gray-900 text-gray-600">파트너 페이지</a></li>
          </ul>
        </div>

        <!-- Right: 액션 + 회사정보 -->
        <div class="md:col-span-5">
          <div class="flex flex-wrap gap-3">
            <a href="/help/faq.php" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm shadow-sm hover:border-gray-300">
              <span>🥟</span><span class="font-medium">자주묻는질문</span>
            </a>
            <a href="/help/contact.php" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm shadow-sm hover:border-gray-300">
              <span>✉️</span><span class="font-medium">1:1 문의하기</span>
            </a>
            <a href="/notices.php" class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm shadow-sm hover:border-gray-300">
              <span>📢</span><span class="font-medium">공지사항</span>
            </a>
          </div>

          <div class="mt-5 space-y-1 text-[13px] leading-6 text-gray-500">
            <p>(주)컬쳐퀵 · 대표이사: 홍길동 · 서울특별시 중구 을지로 264, 11층 1147호</p>
            <p>사업자등록번호: 105-87-89446 · <a href="#" class="underline underline-offset-2 hover:text-gray-700">사업자정보확인</a></p>
            <p>통신판매업신고: 2021-서울금천-2574</p>
            <p>개인정보관리책임자: 장인범 (help@culturequick.com)</p>
            <p>Hosting by (주)스마일서브 · Copyright © <?= date('Y') ?> CultureQuick All Rights Reserved</p>
          </div>
        </div>
      </div>
    </div>
  </footer>
</body>
</html>