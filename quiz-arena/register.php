<?php
require __DIR__ . '/config.php';

if (current_user()) redirect('index.php');

$errors = [];
$name = $email = '';
$role = 'student';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $name     = trim($_POST['name'] ?? '');
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $role     = ($_POST['role'] ?? '') === 'teacher' ? 'teacher' : 'student';

    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter your name (max 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 6) $errors[] = 'Password must be at least 6 characters.';

    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$email]);
        if ($st->fetch()) $errors[] = 'An account with this email already exists.';
    }

    if (!$errors) {
        $st = $pdo->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
        $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$pdo->lastInsertId(), 'name' => $name, 'email' => $email, 'role' => $role];
        flash('Welcome to Quiz Arena, ' . $name . '!');
        redirect($role === 'teacher' ? 'teacher_dashboard.php' : 'index.php');
    }
}

$pageTitle = 'Sign up';
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto max-w-md rounded-2xl bg-white p-8 shadow-sm">
    <h1 class="text-2xl font-bold">Create your account</h1>
    <p class="mt-1 text-sm text-stone-500">Teachers build quizzes. Students compete on them.</p>

    <?php if ($errors): ?>
        <ul class="mt-4 list-disc rounded-lg bg-red-50 py-3 pl-8 pr-4 text-sm text-red-700">
            <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" class="mt-6 space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium">Full name</label>
            <input name="name" value="<?= e($name) ?>" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100">
        </div>
        <div>
            <label class="block text-sm font-medium">Email</label>
            <input type="email" name="email" value="<?= e($email) ?>" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100">
        </div>
        <div>
            <label class="block text-sm font-medium">Password</label>
            <input type="password" name="password" minlength="6" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100">
        </div>
        <div>
            <span class="block text-sm font-medium">I am a</span>
            <div class="mt-2 grid grid-cols-2 gap-3">
                <?php foreach (['student' => 'Student', 'teacher' => 'Teacher'] as $val => $label): ?>
                    <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-stone-300 px-3 py-2 has-[:checked]:border-arena-500 has-[:checked]:bg-arena-50">
                        <input type="radio" name="role" value="<?= $val ?>" <?= $role === $val ? 'checked' : '' ?> class="accent-amber-500">
                        <?= $label ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        <button class="w-full rounded-lg bg-stone-900 py-2.5 font-semibold text-white hover:bg-stone-800">Sign up</button>
    </form>
    <p class="mt-4 text-center text-sm text-stone-500">Already have an account? <a href="login.php" class="font-medium text-arena-600 hover:underline">Log in</a></p>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
