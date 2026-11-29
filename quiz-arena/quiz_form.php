<?php
require __DIR__ . '/config.php';
$user = require_login('teacher');

$id   = (int)($_GET['id'] ?? 0);
$quiz = $id ? teacher_quiz($pdo, $id, $user['id']) : ['title' => '', 'description' => '', 'time_limit_sec' => 300];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $quiz['title']       = trim($_POST['title'] ?? '');
    $quiz['description'] = trim($_POST['description'] ?? '');
    $minutes = (int)($_POST['minutes'] ?? 0);
    $seconds = (int)($_POST['seconds'] ?? 0);
    $quiz['time_limit_sec'] = $minutes * 60 + $seconds;

    if ($quiz['title'] === '' || mb_strlen($quiz['title']) > 200) $errors[] = 'Title is required (max 200 characters).';
    if ($quiz['time_limit_sec'] < 10 || $quiz['time_limit_sec'] > 3 * 3600) $errors[] = 'Time limit must be between 10 seconds and 3 hours.';

    if (!$errors) {
        if ($id) {
            $st = $pdo->prepare('UPDATE quizzes SET title = ?, description = ?, time_limit_sec = ? WHERE id = ? AND teacher_id = ?');
            $st->execute([$quiz['title'], $quiz['description'], $quiz['time_limit_sec'], $id, $user['id']]);
            flash('Quiz updated.');
            redirect('teacher_dashboard.php');
        }
        $st = $pdo->prepare('INSERT INTO quizzes (teacher_id, title, description, time_limit_sec) VALUES (?, ?, ?, ?)');
        $st->execute([$user['id'], $quiz['title'], $quiz['description'], $quiz['time_limit_sec']]);
        flash('Quiz created. Now add some questions.');
        redirect('questions.php?quiz=' . $pdo->lastInsertId());
    }
}

$pageTitle = $id ? 'Edit quiz' : 'New quiz';
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto max-w-2xl">
    <a href="teacher_dashboard.php" class="text-sm text-stone-500 hover:text-stone-800">← Back to dashboard</a>
    <div class="mt-3 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-stone-200">
        <h1 class="text-2xl font-bold"><?= $id ? 'Edit quiz' : 'Create a new quiz' ?></h1>

        <?php if ($errors): ?>
            <ul class="mt-4 list-disc rounded-lg bg-red-50 py-3 pl-8 pr-4 text-sm text-red-700">
                <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <form method="post" class="mt-6 space-y-5">
            <?= csrf_field() ?>
            <div>
                <label class="block text-sm font-medium">Title</label>
                <input name="title" value="<?= e($quiz['title']) ?>" required maxlength="200" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100">
            </div>
            <div>
                <label class="block text-sm font-medium">Description <span class="text-stone-400">(optional)</span></label>
                <textarea name="description" rows="3" class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100"><?= e($quiz['description']) ?></textarea>
            </div>
            <div>
                <label class="block text-sm font-medium">Time limit</label>
                <div class="mt-1 flex items-center gap-2">
                    <input type="number" name="minutes" min="0" max="180" value="<?= intdiv((int)$quiz['time_limit_sec'], 60) ?>" class="w-24 rounded-lg border border-stone-300 px-3 py-2">
                    <span class="text-sm text-stone-500">min</span>
                    <input type="number" name="seconds" min="0" max="59" value="<?= (int)$quiz['time_limit_sec'] % 60 ?>" class="w-24 rounded-lg border border-stone-300 px-3 py-2">
                    <span class="text-sm text-stone-500">sec</span>
                </div>
                <p class="mt-1 text-xs text-stone-400">The quiz auto-submits when the timer reaches zero.</p>
            </div>
            <button class="rounded-lg bg-stone-900 px-5 py-2.5 font-semibold text-white hover:bg-stone-800"><?= $id ? 'Save changes' : 'Create & add questions' ?></button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
