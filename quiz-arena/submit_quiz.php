<?php
require __DIR__ . '/config.php';
$user = require_login('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('index.php');
csrf_check();

$st = $pdo->prepare('SELECT * FROM attempts WHERE id = ? AND student_id = ?');
$st->execute([(int)($_POST['attempt_id'] ?? 0), $user['id']]);
$attempt = $st->fetch();
if (!$attempt) {
    flash('Attempt not found.', 'error');
    redirect('index.php');
}
if ($attempt['status'] !== 'in_progress') {
    redirect('result.php?attempt=' . $attempt['id']); // already graded (e.g. double submit)
}

$st = $pdo->prepare('SELECT * FROM quizzes WHERE id = ?');
$st->execute([$attempt['quiz_id']]);
$quiz = $st->fetch();

// Server-side time check: the JS timer can be tampered with, the server clock can't.
$elapsed  = time() - strtotime($attempt['started_at']);
$timedOut = $elapsed > (int)$quiz['time_limit_sec'] + GRACE_SECONDS;

$answers = [];
foreach ((array)($_POST['answers'] ?? []) as $qid => $opt) {
    $answers[(int)$qid] = is_string($opt) ? $opt : null;
}

finalize_attempt($pdo, $attempt, $quiz, $answers, $timedOut);

if ($timedOut) {
    flash('Your submission arrived after the time limit, so answers were not counted.', 'error');
} elseif (($_POST['auto'] ?? '0') === '1') {
    flash("Time's up! Your answers were submitted automatically.");
}
redirect('result.php?attempt=' . $attempt['id']);
