<?php
// 1) 부트스트랩만 먼저 로드(POST 처리 후 리다이렉트 위해 헤더 출력 전)
require_once __DIR__ . '/inc/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    // 2) 입력값 수집 & 정규화
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm  = (string)($_POST['password_confirm'] ?? '');

    // 3) 서버측 검증
    $errors = [];

    if ($name === '' || mb_strlen($name) < 2 || mb_strlen($name) > 40) {
        $errors[] = '이름은 2~40자로 입력해주세요.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '이메일 형식이 올바르지 않습니다.';
    }
    if (strlen($password) < 8) {
        $errors[] = '비밀번호는 8자 이상이어야 합니다.';
    }
    if ($password !== $confirm) {
        $errors[] = '비밀번호 확인이 일치하지 않습니다.';
    }

    // 4) 중복 이메일 체크
    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ((int)$stmt->fetchColumn() > 0) {
            $errors[] = '이미 사용 중인 이메일입니다.';
        }
    }

    // 5) 에러 있으면 플래시에 담고 다시 표시
    if (!empty($errors)) {
        set_flash('error', implode(' ', $errors));
        // 기존 입력값 보존 (아주 간단히 세션에 저장)
        $_SESSION['_old'] = ['name'=>$name, 'email'=>$email];
        redirect('/signup.php');
    }

    // 6) 저장
    try {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, name, role) VALUES (?, ?, ?, 'user')");
        $stmt->execute([$email, $hash, $name]);

        // 7) 성공: 자동 로그인 or 로그인 페이지로 이동 (여기선 로그인 페이지로)
        set_flash('success', '회원가입이 완료되었습니다. 로그인 해주세요.');
        redirect('/login.php');
    } catch (Throwable $e) {
        // UNIQUE 제약 등 DB 에러 처리
        set_flash('error', '회원가입 처리 중 오류가 발생했습니다. 잠시 후 다시 시도해주세요.');
        redirect('/signup.php');
    }
}

// 8) GET: 화면 출력
require_once __DIR__ . '/inc/header.php';

// old 값 복원 후 즉시 제거
$old = $_SESSION['_old'] ?? ['name'=>'','email'=>''];
unset($_SESSION['_old']);
?>
<section class="flex items-center justify-center py-12">
  <div class="w-full max-w-md">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h1 class="text-2xl font-extrabold mb-2">회원가입</h1>
      <p class="text-sm text-gray-500 mb-6">컬쳐퀵에 오신 것을 환영합니다 👋</p>

      <form method="post" action="/signup.php" class="space-y-4">
        <?= csrf_input() ?>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">이름</label>
          <input type="text" name="name" value="<?= h($old['name'] ?? '') ?>"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="홍길동" required>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">이메일</label>
          <input type="email" name="email" value="<?= h($old['email'] ?? '') ?>"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="you@example.com" required>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">비밀번호</label>
          <input type="password" name="password"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="8자 이상" minlength="8" required>
        </div>

        <div>
          <label class="block text-sm font-medium text-gray-700 mb-1">비밀번호 확인</label>
          <input type="password" name="password_confirm"
                 class="w-full rounded-xl border px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500"
                 placeholder="다시 입력" minlength="8" required>
        </div>

        <button class="w-full rounded-xl bg-indigo-600 text-white py-2.5 text-sm font-semibold hover:bg-indigo-700">
          회원가입
        </button>
      </form>

      <p class="mt-4 text-xs text-gray-500">
        이미 계정이 있으신가요?
        <a class="text-indigo-600 hover:underline" href="/login.php">로그인</a>
      </p>
    </div>

    <p class="text-[11px] text-gray-500 mt-4 text-center">
      가입 시 개인정보 처리방침과 이용약관에 동의하게 됩니다.
    </p>
  </div>
</section>

<?php require_once __DIR__ . '/inc/footer.php'; ?>