<?php
require __DIR__ . '/config.php';
$user = require_login('student');

$st = $pdo->prepare('SELECT * FROM quizzes WHERE id = ? AND is_published = 1');
$st->execute([(int)($_GET['id'] ?? 0)]);
$quiz = $st->fetch();
if (!$quiz) {
    flash('That quiz is not available.', 'error');
    redirect('index.php');
}

$qs = $pdo->prepare('SELECT id, question_text, option_a, option_b, option_c, option_d FROM questions WHERE quiz_id = ? ORDER BY position, id');
$qs->execute([$quiz['id']]);
$questions = $qs->fetchAll();
if (!$questions) {
    flash('This quiz has no questions yet.', 'error');
    redirect('index.php');
}

// Start (or resume) the single attempt. The server clock is the source of truth,
// so refreshing the page does NOT reset the timer.
$pdo->prepare("INSERT IGNORE INTO attempts (quiz_id, student_id, started_at) VALUES (?, ?, ?)")
    ->execute([$quiz['id'], $user['id'], date('Y-m-d H:i:s')]);
$st = $pdo->prepare('SELECT * FROM attempts WHERE quiz_id = ? AND student_id = ?');
$st->execute([$quiz['id'], $user['id']]);
$attempt = $st->fetch();

if ($attempt['status'] !== 'in_progress') {
    redirect('result.php?attempt=' . $attempt['id']);
}

$remaining = (int)$quiz['time_limit_sec'] - (time() - strtotime($attempt['started_at']));
if ($remaining <= -GRACE_SECONDS) {
    // Came back long after time ran out: close the attempt with no answers.
    finalize_attempt($pdo, $attempt, $quiz, [], true);
    flash('Time ran out on this quiz.', 'error');
    redirect('result.php?attempt=' . $attempt['id']);
}
$remaining = max(0, $remaining);

$pageTitle = $quiz['title'];
require __DIR__ . '/includes/header.php';
?>
<!-- Sticky timer bar -->
<div id="timerBar" class="sticky top-0 z-20 -mx-4 mb-6 border-b border-stone-200 bg-stone-100/95 px-4 py-3 backdrop-blur">
    <div class="flex items-center justify-between gap-4">
        <div class="min-w-0">
            <h1 class="truncate text-lg font-bold"><?= e($quiz['title']) ?></h1>
            <p class="text-xs text-stone-500"><span id="answeredCount">0</span> / <?= count($questions) ?> answered</p>
        </div>
        <div id="timerBox" class="flex items-center gap-2 rounded-xl bg-stone-900 px-4 py-2 font-mono text-2xl font-bold text-white transition-colors">
            <span aria-hidden="true">⏱</span><span id="timer" aria-live="polite"><?= format_time($remaining) ?></span>
        </div>
    </div>
    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-stone-200">
        <div id="timerProgress" class="h-full bg-arena-500 transition-[width] duration-1000 ease-linear" style="width: <?= round($remaining / $quiz['time_limit_sec'] * 100, 2) ?>%"></div>
    </div>
</div>

<form id="quizForm" method="post" action="submit_quiz.php"
      data-remaining="<?= $remaining ?>"
      data-total="<?= (int)$quiz['time_limit_sec'] ?>"
      data-attempt="<?= (int)$attempt['id'] ?>"
      class="mx-auto max-w-3xl space-y-5">
    <?= csrf_field() ?>
    <input type="hidden" name="attempt_id" value="<?= (int)$attempt['id'] ?>">
    <input type="hidden" name="auto" id="autoFlag" value="0">

    <?php foreach ($questions as $i => $q): ?>
        <fieldset class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
            <legend class="sr-only">Question <?= $i + 1 ?></legend>
            <p class="font-semibold"><span class="mr-1 text-arena-600">Q<?= $i + 1 ?>.</span><?= nl2br(e($q['question_text'])) ?></p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <?php foreach (['A', 'B', 'C', 'D'] as $L): ?>
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-stone-200 px-4 py-3 text-sm transition hover:border-arena-400 has-[:checked]:border-arena-500 has-[:checked]:bg-arena-50 has-[:checked]:font-semibold">
                        <input type="radio" name="answers[<?= (int)$q['id'] ?>]" value="<?= $L ?>" class="h-4 w-4 accent-amber-500">
                        <span class="font-bold text-stone-400"><?= $L ?></span>
                        <span><?= e($q['option_' . strtolower($L)]) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
    <?php endforeach; ?>

    <div class="flex items-center justify-between rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200">
        <p class="text-sm text-stone-500">Unanswered questions count as wrong.</p>
        <button id="submitBtn" type="submit" class="rounded-lg bg-stone-900 px-6 py-2.5 font-semibold text-white hover:bg-stone-800 disabled:opacity-60">Submit answers</button>
    </div>
</form>

<!-- Time-up overlay -->
<div id="timeUp" class="fixed inset-0 z-50 hidden items-center justify-center bg-stone-900/80">
    <div class="rounded-2xl bg-white px-10 py-8 text-center shadow-xl">
        <p class="text-4xl">⏰</p>
        <p class="mt-2 text-xl font-bold">Time's up!</p>
        <p class="mt-1 text-sm text-stone-500">Submitting your answers…</p>
    </div>
</div>

<script src="assets/quiz.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
