<?php
$user = current_user();
$pageTitle = $pageTitle ?? 'Quiz Arena';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> · Quiz Arena</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: { extend: { colors: { arena: { 50:'#fff8eb',100:'#feeac7',400:'#fbb03b',500:'#f59e0b',600:'#d97706',900:'#1c1917' } } } }
        };
    </script>
</head>
<body class="bg-stone-100 text-stone-800 min-h-screen flex flex-col">
<header class="bg-stone-900 text-stone-100">
    <nav class="max-w-6xl mx-auto px-4 py-3 flex flex-wrap items-center gap-x-6 gap-y-2">
        <a href="index.php" class="flex items-center gap-2 font-extrabold text-lg tracking-tight">
            <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-arena-500 text-stone-900">Q</span>
            Quiz<span class="text-arena-400">Arena</span>
        </a>
        <div class="flex flex-wrap items-center gap-4 text-sm">
            <a href="index.php" class="hover:text-arena-400">Quizzes</a>
            <a href="leaderboard.php" class="hover:text-arena-400">Leaderboard</a>
            <?php if ($user && $user['role'] === 'teacher'): ?>
                <a href="teacher_dashboard.php" class="hover:text-arena-400">My Dashboard</a>
            <?php endif; ?>
        </div>
        <div class="ml-auto flex items-center gap-3 text-sm">
            <?php if ($user): ?>
                <span class="text-stone-400"><?= e($user['name']) ?>
                    <span class="ml-1 rounded bg-stone-700 px-1.5 py-0.5 text-xs uppercase"><?= e($user['role']) ?></span>
                </span>
                <a href="logout.php" class="rounded-md border border-stone-600 px-3 py-1.5 hover:bg-stone-800">Log out</a>
            <?php else: ?>
                <a href="login.php" class="hover:text-arena-400">Log in</a>
                <a href="register.php" class="rounded-md bg-arena-500 px-3 py-1.5 font-semibold text-stone-900 hover:bg-arena-400">Sign up</a>
            <?php endif; ?>
        </div>
    </nav>
</header>
<main class="flex-1 max-w-6xl w-full mx-auto px-4 py-8">
<?php foreach (take_flashes() as $f): ?>
    <div class="mb-4 rounded-lg px-4 py-3 text-sm <?= $f['type'] === 'error' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800' ?>">
        <?= e($f['msg']) ?>
    </div>
<?php endforeach; ?>
