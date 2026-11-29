<?php
require __DIR__ . '/config.php';
$user = require_login();

$st = $pdo->prepare("SELECT a.*, q.title, q.time_limit_sec, q.teacher_id, u.name AS student_name
                     FROM attempts a
                     JOIN quizzes q ON q.id = a.quiz_id
                     JOIN users u ON u.id = a.student_id
                     WHERE a.id = ?");
$st->execute([(int)($_GET['attempt'] ?? 0)]);
$a = $st->fetch();

$allowed = $a && (
    ($user['role'] === 'student' && (int)$a['student_id'] === $user['id']) ||
    ($user['role'] === 'teacher' && (int)$a['teacher_id'] === $user['id'])
);
if (!$allowed) {
    flash('Result not found.', 'error');
    redirect('index.php');
}
if ($a['status'] === 'in_progress') {
    redirect('take_quiz.php?id=' . $a['quiz_id']);
}

$pct = $a['total'] > 0 ? (int)round($a['score'] / $a['total'] * 100) : 0;

// Rank: better score, or same score in less time, or same both but submitted earlier
$r = $pdo->prepare("SELECT COUNT(*) + 1 FROM attempts
                    WHERE quiz_id = ? AND status <> 'in_progress'
                      AND (score > ? OR (score = ? AND time_taken_sec < ?)
                           OR (score = ? AND time_taken_sec = ? AND submitted_at < ?))");
$r->execute([$a['quiz_id'], $a['score'], $a['score'], $a['time_taken_sec'], $a['score'], $a['time_taken_sec'], $a['submitted_at']]);
$rank = (int)$r->fetchColumn();
$c = $pdo->prepare("SELECT COUNT(*) FROM attempts WHERE quiz_id = ? AND status <> 'in_progress'");
$c->execute([$a['quiz_id']]);
$players = (int)$c->fetchColumn();

$rv = $pdo->prepare('SELECT q.*, aa.selected_option, aa.is_correct
                     FROM questions q
                     LEFT JOIN attempt_answers aa ON aa.question_id = q.id AND aa.attempt_id = ?
                     WHERE q.quiz_id = ? ORDER BY q.position, q.id');
$rv->execute([$a['id'], $a['quiz_id']]);
$review = $rv->fetchAll();

[$verdict, $ring] = match (true) {
    $pct >= 90 => ['Outstanding!', 'text-emerald-500'],
    $pct >= 70 => ['Great job!', 'text-emerald-500'],
    $pct >= 50 => ['Not bad!', 'text-amber-500'],
    default    => ['Keep practising!', 'text-red-500'],
};

$pageTitle = 'Result · ' . $a['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto max-w-3xl">
    <section class="rounded-3xl bg-stone-900 p-8 text-white">
        <p class="text-sm text-stone-400"><?= e($a['title']) ?><?= $user['role'] === 'teacher' ? ' · ' . e($a['student_name']) : '' ?></p>
        <div class="mt-4 flex flex-col items-center gap-8 sm:flex-row">
            <!-- Score ring -->
            <div class="relative h-36 w-36 shrink-0">
                <svg viewBox="0 0 36 36" class="h-36 w-36 -rotate-90">
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" stroke-width="3" class="text-stone-700"/>
                    <circle cx="18" cy="18" r="15.9" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
                            stroke-dasharray="<?= $pct ?> 100" class="<?= $ring ?>"/>
                </svg>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-3xl font-extrabold"><?= $pct ?>%</span>
                    <span class="text-xs text-stone-400"><?= (int)$a['score'] ?> / <?= (int)$a['total'] ?></span>
                </div>
            </div>
            <div class="flex-1 text-center sm:text-left">
                <h1 class="text-3xl font-extrabold"><?= $a['status'] === 'timed_out' ? 'Time ran out' : $verdict ?></h1>
                <div class="mt-4 grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl bg-stone-800 p-3"><p class="text-xs text-stone-400">Rank</p><p class="text-xl font-bold text-arena-400">#<?= $rank ?><span class="text-sm text-stone-500">/<?= $players ?></span></p></div>
                    <div class="rounded-xl bg-stone-800 p-3"><p class="text-xs text-stone-400">Time</p><p class="text-xl font-bold"><?= format_time((int)$a['time_taken_sec']) ?></p></div>
                    <div class="rounded-xl bg-stone-800 p-3"><p class="text-xs text-stone-400">Correct</p><p class="text-xl font-bold"><?= (int)$a['score'] ?></p></div>
                </div>
                <div class="mt-5 flex flex-wrap justify-center gap-3 sm:justify-start">
                    <a href="leaderboard.php?quiz=<?= (int)$a['quiz_id'] ?>" class="rounded-lg bg-arena-500 px-4 py-2 text-sm font-semibold text-stone-900 hover:bg-arena-400">🏆 View leaderboard</a>
                    <a href="index.php" class="rounded-lg border border-stone-600 px-4 py-2 text-sm font-semibold hover:bg-stone-800">More quizzes</a>
                </div>
            </div>
        </div>
    </section>

    <h2 class="mt-10 mb-4 text-xl font-bold">Answer review</h2>
    <div class="space-y-4">
        <?php foreach ($review as $i => $q): ?>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 <?= $q['is_correct'] ? 'ring-emerald-200' : 'ring-red-200' ?>">
                <div class="flex items-start justify-between gap-3">
                    <p class="font-semibold"><span class="text-stone-400">Q<?= $i + 1 ?>.</span> <?= nl2br(e($q['question_text'])) ?></p>
                    <?php if ($q['is_correct']): ?>
                        <span class="shrink-0 rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">Correct</span>
                    <?php elseif ($q['selected_option'] === null): ?>
                        <span class="shrink-0 rounded-full bg-stone-200 px-2.5 py-1 text-xs font-bold text-stone-600">Skipped</span>
                    <?php else: ?>
                        <span class="shrink-0 rounded-full bg-red-100 px-2.5 py-1 text-xs font-bold text-red-700">Wrong</span>
                    <?php endif; ?>
                </div>
                <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                    <?php foreach (['A', 'B', 'C', 'D'] as $L):
                        $isCorrect = $q['correct_option'] === $L;
                        $isPicked  = $q['selected_option'] === $L;
                        $cls = $isCorrect ? 'bg-emerald-50 text-emerald-800 ring-1 ring-emerald-300 font-semibold'
                             : ($isPicked ? 'bg-red-50 text-red-800 ring-1 ring-red-300 line-through' : 'bg-stone-50 text-stone-600'); ?>
                        <li class="rounded-lg px-3 py-2 text-sm <?= $cls ?>">
                            <span class="font-bold"><?= $L ?>.</span> <?= e($q['option_' . strtolower($L)]) ?>
                            <?= $isPicked ? '<span class="ml-1 text-xs no-underline">(your answer)</span>' : '' ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
