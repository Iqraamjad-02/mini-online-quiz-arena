<?php
require __DIR__ . '/config.php';

$user = current_user();

$sql = "SELECT q.*, u.name AS teacher_name,
               (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count,
               (SELECT COUNT(*) FROM attempts WHERE quiz_id = q.id AND status <> 'in_progress') AS players
        FROM quizzes q JOIN users u ON u.id = q.teacher_id
        WHERE q.is_published = 1
        ORDER BY q.created_at DESC";
$quizzes = $pdo->query($sql)->fetchAll();

// Student's own attempts, keyed by quiz id
$myAttempts = [];
if ($user && $user['role'] === 'student') {
    $st = $pdo->prepare('SELECT * FROM attempts WHERE student_id = ?');
    $st->execute([$user['id']]);
    foreach ($st->fetchAll() as $a) $myAttempts[$a['quiz_id']] = $a;
}

$pageTitle = 'Quizzes';
require __DIR__ . '/includes/header.php';
?>

<?php if (!$user): ?>
<section class="mb-10 overflow-hidden rounded-3xl bg-stone-900 px-8 py-12 text-white">
    <p class="text-sm font-semibold uppercase tracking-widest text-arena-400">Timed · Instant · Competitive</p>
    <h1 class="mt-2 max-w-2xl text-4xl font-extrabold leading-tight md:text-5xl">Step into the Quiz Arena.</h1>
    <p class="mt-4 max-w-xl text-stone-300">Teachers create MCQ quizzes with a time limit. Students race the clock, get their score the moment they finish, and climb the leaderboard.</p>
    <div class="mt-8 flex gap-3">
        <a href="register.php" class="rounded-lg bg-arena-500 px-5 py-2.5 font-semibold text-stone-900 hover:bg-arena-400">Get started</a>
        <a href="login.php" class="rounded-lg border border-stone-600 px-5 py-2.5 font-semibold hover:bg-stone-800">Log in</a>
    </div>
</section>
<?php endif; ?>

<div class="mb-6 flex items-end justify-between">
    <div>
        <h2 class="text-2xl font-bold">Available quizzes</h2>
        <p class="text-sm text-stone-500"><?= count($quizzes) ?> live quiz<?= count($quizzes) === 1 ? '' : 'zes' ?></p>
    </div>
    <?php if ($user && $user['role'] === 'teacher'): ?>
        <a href="quiz_form.php" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-800">+ New quiz</a>
    <?php endif; ?>
</div>

<?php if (!$quizzes): ?>
    <div class="rounded-2xl border-2 border-dashed border-stone-300 p-12 text-center text-stone-500">
        No quizzes are live yet. <?php if ($user && $user['role'] === 'teacher'): ?>Create one and publish it.<?php else: ?>Check back soon.<?php endif; ?>
    </div>
<?php else: ?>
<div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($quizzes as $q):
        $att = $myAttempts[$q['id']] ?? null; ?>
        <article class="flex flex-col rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-200 transition hover:-translate-y-0.5 hover:shadow-md">
            <div class="flex items-center gap-2 text-xs font-semibold">
                <span class="rounded-full bg-arena-100 px-2.5 py-1 text-arena-600">⏱ <?= format_time((int)$q['time_limit_sec']) ?></span>
                <span class="rounded-full bg-stone-100 px-2.5 py-1 text-stone-600"><?= (int)$q['question_count'] ?> questions</span>
            </div>
            <h3 class="mt-4 text-lg font-bold"><?= e($q['title']) ?></h3>
            <p class="mt-1 line-clamp-3 flex-1 text-sm text-stone-500"><?= e($q['description']) ?></p>
            <p class="mt-4 text-xs text-stone-400">by <?= e($q['teacher_name']) ?> · <?= (int)$q['players'] ?> played</p>
            <div class="mt-4 flex gap-2">
                <?php if (!$user): ?>
                    <a href="login.php" class="flex-1 rounded-lg bg-stone-900 py-2 text-center text-sm font-semibold text-white hover:bg-stone-800">Log in to play</a>
                <?php elseif ($user['role'] === 'student'): ?>
                    <?php if ($att && $att['status'] !== 'in_progress'): ?>
                        <a href="result.php?attempt=<?= (int)$att['id'] ?>" class="flex-1 rounded-lg bg-emerald-600 py-2 text-center text-sm font-semibold text-white hover:bg-emerald-700">
                            Score: <?= (int)$att['score'] ?>/<?= (int)$att['total'] ?>
                        </a>
                    <?php elseif ($att): ?>
                        <a href="take_quiz.php?id=<?= (int)$q['id'] ?>" class="flex-1 rounded-lg bg-arena-500 py-2 text-center text-sm font-semibold text-stone-900 hover:bg-arena-400">Resume (clock running)</a>
                    <?php else: ?>
                        <a href="take_quiz.php?id=<?= (int)$q['id'] ?>" class="flex-1 rounded-lg bg-stone-900 py-2 text-center text-sm font-semibold text-white hover:bg-stone-800">Start quiz</a>
                    <?php endif; ?>
                <?php endif; ?>
                <a href="leaderboard.php?quiz=<?= (int)$q['id'] ?>" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium hover:bg-stone-50" title="Leaderboard">🏆</a>
            </div>
        </article>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
