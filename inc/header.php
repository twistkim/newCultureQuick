<?php
// 공용 헤더 (Tailwind 네비게이션)
require_once __DIR__ . '/_bootstrap.php';
?>
<!DOCTYPE html>
<html lang="ko">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>컬쳐퀵</title>
  <!-- Tailwind CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="icon" href="/favicon.ico"/>
  <link rel="stylesheet" href="/assets/css/app.css">
  <script src="/assets/js/api.js" defer></script>
  <script src="/assets/js/app.js" defer></script>
  <script>
    // 모바일 메뉴 토글
    function toggleNav(){ document.getElementById('mobile-nav').classList.toggle('hidden'); }
  </script>
</head>
<body class="min-h-screen bg-gray-50 text-gray-900">
  <!-- Top Bar -->
  <header class="border-b bg-white/80 backdrop-blur sticky top-0 z-40">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
      <div class="flex h-16 items-center justify-between">
        <!-- Left -->
        <div class="flex items-center gap-4">
          <a href="/" class="text-xl font-extrabold tracking-tight">
            <span class="bg-gradient-to-r from-rose-500 to-indigo-500 bg-clip-text text-transparent">컬쳐퀵</span>
          </a>
          <nav class="hidden md:flex items-center gap-6 text-sm">
            <a href="/" class="hover:text-indigo-600">홈</a>
            <a href="/catalog.php" class="hover:text-indigo-600">공연목록</a>

            <?php if (is_logged_in() && !is_admin() && (!is_partner() || partner_status()!=='approved')): ?>
              <div class="h-5 w-px bg-gray-200 mx-1"></div>
              <?php $ps = function_exists('partner_status') ? partner_status() : null; ?>
              <a href="/partner/apply.php" class="hover:text-indigo-600">
                파트너 신청<?= ($ps==='pending' ? ' (승인 대기)' : ($ps==='rejected' ? ' (반려)' : '')) ?>
              </a>
            <?php endif; ?>

            <?php if (is_partner() && partner_status()==='approved'): ?>
              <div class="h-5 w-px bg-gray-200 mx-1"></div>
              <a href="/partner/index.php" class="hover:text-indigo-600">파트너 대시보드</a>
              <a href="/partner/shows_list.php" class="hover:text-indigo-600">공연관리</a>
              <a href="/partner/bulk_upload.php" class="hover:text-indigo-600">대량업로드</a>
            <?php endif; ?>

            <?php if (is_admin()): ?>
              <div class="h-5 w-px bg-gray-200 mx-1"></div>
              <a href="/admin/index.php" class="hover:text-indigo-600">관리자 대시보드</a>
              <a href="/admin/shows_list.php" class="hover:text-indigo-600">공연관리</a>
              <a href="/admin/orders.php" class="hover:text-indigo-600">주문관리</a>
              <a href="/admin/partners.php" class="hover:text-indigo-600">파트너승인</a>
              <a href="/admin/bulk_upload.php" class="hover:text-indigo-600">대량업로드</a>
            <?php endif; ?>
          </nav>
        </div>

        <!-- Right -->
        <div class="flex items-center gap-3">
          <?php if (is_logged_in()): ?>
            <a href="/my.php" class="hidden sm:inline text-sm hover:text-indigo-600">마이</a>
            <a href="/cart.php" class="relative inline-flex items-center gap-2 rounded-full border px-3 py-1.5 text-sm hover:border-indigo-400">
              장바구니
              <?php $cc = get_cart_count(); if ($cc>0): ?>
                <span class="ml-1 inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-indigo-600 px-1 text-xs font-bold text-white">
                  <?= (int)$cc ?>
                </span>
              <?php endif; ?>
            </a>
            <a href="/logout.php" class="text-sm rounded-md px-3 py-1.5 border hover:bg-gray-50">로그아웃</a>
          <?php else: ?>
            <a href="/login.php" class="text-sm hover:text-indigo-600">로그인</a>
            <a href="/signup.php" class="text-sm rounded-md bg-indigo-600 px-3 py-1.5 font-semibold text-white hover:bg-indigo-700">회원가입</a>
          <?php endif; ?>

          <button class="md:hidden inline-flex items-center justify-center rounded-md border p-2" onclick="toggleNav()" aria-label="Open menu">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Nav -->
    <div id="mobile-nav" class="md:hidden hidden border-t bg-white">
      <nav class="mx-auto max-w-7xl px-4 py-3 flex flex-col gap-3 text-sm">
        <a href="/" class="hover:text-indigo-600">홈</a>
        <a href="/catalog.php" class="hover:text-indigo-600">공연목록</a>

        <?php if (is_logged_in() && !is_admin() && (!is_partner() || partner_status()!=='approved')): ?>
          <a href="/partner/apply.php" class="hover:text-indigo-600">파트너 신청<?php $ps = function_exists('partner_status') ? partner_status() : null; echo $ps==='pending'?' (승인 대기)':($ps==='rejected'?' (반려)':''); ?></a>
        <?php endif; ?>

        <?php if (is_partner() && partner_status()==='approved'): ?>
          <div class="h-px bg-gray-200 my-1"></div>
          <a href="/partner/index.php" class="hover:text-indigo-600">파트너 대시보드</a>
          <a href="/partner/shows_list.php" class="hover:text-indigo-600">공연관리</a>
          <a href="/partner/bulk_upload.php" class="hover:text-indigo-600">대량업로드</a>
        <?php endif; ?>

        <?php if (is_admin()): ?>
          <div class="h-px bg-gray-200 my-1"></div>
          <a href="/admin/index.php" class="hover:text-indigo-600">관리자 대시보드</a>
          <a href="/admin/shows_list.php" class="hover:text-indigo-600">공연관리</a>
          <a href="/admin/orders.php" class="hover:text-indigo-600">주문관리</a>
          <a href="/admin/partners.php" class="hover:text-indigo-600">파트너승인</a>
          <a href="/admin/bulk_upload.php" class="hover:text-indigo-600">대량업로드</a>
        <?php endif; ?>

        <div class="h-px bg-gray-200 my-1"></div>
        <?php if (is_logged_in()): ?>
          <a href="/my.php" class="hover:text-indigo-600">마이</a>
          <a href="/cart.php" class="hover:text-indigo-600">장바구니 (<?= (int)get_cart_count(); ?>)</a>
          <a href="/logout.php" class="hover:text-indigo-600">로그아웃</a>
        <?php else: ?>
          <a href="/login.php" class="hover:text-indigo-600">로그인</a>
          <a href="/signup.php" class="hover:text-indigo-600">회원가입</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <!-- 플래시 메시지 -->
  <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 mt-4">
    <?php if (has_flash('success')): ?>
      <div class="mb-4 rounded-lg bg-green-50 text-green-800 px-4 py-3"><?= h(get_flash('success')) ?></div>
    <?php endif; ?>
    <?php if (has_flash('error')): ?>
      <div class="mb-4 rounded-lg bg-rose-50 text-rose-800 px-4 py-3"><?= h(get_flash('error')) ?></div>
    <?php endif; ?>
  </div>

  <!-- 메인 컨텐츠 래퍼 시작 (각 페이지에서 닫을 필요 없음: footer가 닫아줌) -->
  <main class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">