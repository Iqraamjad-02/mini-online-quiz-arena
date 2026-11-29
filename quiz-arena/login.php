<?php
require __DIR__ . '/config.php';

if (current_user()) redirect('index.php');

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && password_verify($password, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$u['id'], 'name' => $u['name'], 'email' => $u['email'], 'role' => $u['role']];
        flash('Logged in. Good luck in the arena!');
        redirect($u['role'] === 'teacher' ? 'teacher_dashboard.php' : 'index.php');
    }
    $error = 'Incorrect email or password.';
}

$pageTitle = 'Log in';
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto max-w-md rounded-2xl bg-white p-8 shadow-sm">
    <h1 class="text-2xl font-bold">Log in</h1>
    <?php if ($error): ?>
        <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" class="mt-6 space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium">Email</label>
            <input type="email" name="email" value="<?= e($email) ?>" required autofocus class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100">
        </div>
        <div>
            <label class="block text-sm font-medium">Password</label>
            <input type="password" name="password" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100">
        </div>
        <button class="w-full rounded-lg bg-stone-900 py-2.5 font-semibold text-white hover:bg-stone-800">Log in</button>
    </form>
    <div class="mt-6 rounded-lg bg-stone-50 p-3 text-xs text-stone-500">
        <p class="font-semibold text-stone-600">Demo accounts (password: <code>password123</code>)</p>
        <p>teacher@quiz.test · student@quiz.test</p>
    </div>
    <p class="mt-4 text-center text-sm text-stone-500">New here? <a href="register.php" class="font-medium text-arena-600 hover:underline">Create an account</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
