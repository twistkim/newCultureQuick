<?php
require_once __DIR__ . '/inc/_bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf();

    $email = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $errors = [];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = '이메일 형식이 올바르지 않습니다.';
    }
    if ($password === '') {
        $errors[] = '비밀번호를 입력해주세요.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare("SELECT id, email, password_hash, name, role FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = '이메일 또는 비밀번호가 올바르지 않습니다.';
        }
    }

    if (!empty($errors)) {
        set_flash('error', implode(' ', $errors));
        $_SESSION['_old'] = ['email'=>$email];
        redirect('/login.php');
    }

    // 로그인 성공
    $_SESSION['user'] = [
        'id' => $user['id'],
        'email' => $user['email'],
        'name' => $user['name'],
        'role' => $user['role']
    ];

    set_flash('success', '로그인되었습니다.');
    redirect('/'); // 로그인 후 메인 페이지로
}

// GET 요청 시 로그인 화면 출력
require_once __DIR__ . '/inc/header.php';
$old = $_SESSION['_old'] ?? ['email'=>''];
unset($_SESSION['_old']);
?>

<section class="flex items-center justify-center py-12">
  <div class="w-full max-w-md">
    <div class="rounded-2xl bg-white shadow-sm ring-1 ring-gray-100 p-6">
      <h1 class="text-2xl font-extrabold mb-2">로그인</h1>
      <p class="text-sm text-gray-500 mb-6">컬쳐퀵에 다시 오신 걸 환영합니다 👋</p>

      <form method="post" action="/login.php" class="space-y-4">
        <?= csrf_input() ?>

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
                 placeholder="비밀번호를 입력하세요" required>
        </div>

        <button class="w-full rounded-xl bg-indigo-600 text-white py-2.5 text-sm font-semibold hover:bg-indigo-700">
          로그인
        </button>
      </form>

      <p class="mt-4 text-xs text-gray-500">
        아직 계정이 없으신가요?
        <a class="text-indigo-600 hover:underline" href="/signup.php">회원가입</a>
      </p>
    </div>

    <p class="text-[11px] text-gray-500 mt-4 text-center">
      비밀번호를 잊으셨다면 관리자에게 문의해주세요.
    </p>
  </div>
</section>

<?php require_once __DIR__ . '/inc/footer.php'; ?>