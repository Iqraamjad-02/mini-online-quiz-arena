<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(?string $role = null): array
{
    $user = current_user();
    if (!$user) {
        flash('Please log in first.', 'error');
        redirect('login.php');
    }
    if ($role !== null && $user['role'] !== $role) {
        flash('You do not have access to that page.', 'error');
        redirect('index.php');
    }
    return $user;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid form token. Go back and refresh the page.');
    }
}

function flash(string $msg, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function format_time(int $seconds): string
{
    return sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
}

/** Load a quiz owned by the logged-in teacher, or stop. */
function teacher_quiz(PDO $pdo, int $quizId, int $teacherId): array
{
    $st = $pdo->prepare('SELECT * FROM quizzes WHERE id = ? AND teacher_id = ?');
    $st->execute([$quizId, $teacherId]);
    $quiz = $st->fetch();
    if (!$quiz) {
        flash('Quiz not found.', 'error');
        redirect('teacher_dashboard.php');
    }
    return $quiz;
}

/**
 * Grade and close an attempt. $answers = [question_id => 'A'|'B'|'C'|'D'].
 * If $timedOut is true (submission arrived after time + grace), answers are discarded.
 */
function finalize_attempt(PDO $pdo, array $attempt, array $quiz, array $answers, bool $timedOut): void
{
    $now     = time();
    $elapsed = $now - strtotime($attempt['started_at']);
    $taken   = max(0, min($elapsed, (int)$quiz['time_limit_sec']));

    $qs = $pdo->prepare('SELECT id, correct_option FROM questions WHERE quiz_id = ?');
    $qs->execute([$quiz['id']]);
    $questions = $qs->fetchAll();

    $score = 0;
    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('INSERT INTO attempt_answers (attempt_id, question_id, selected_option, is_correct)
                              VALUES (?, ?, ?, ?)
                              ON DUPLICATE KEY UPDATE selected_option = VALUES(selected_option), is_correct = VALUES(is_correct)');
        foreach ($questions as $q) {
            $sel = $timedOut ? null : ($answers[$q['id']] ?? null);
            if ($sel !== null && !in_array($sel, ['A', 'B', 'C', 'D'], true)) {
                $sel = null;
            }
            $ok = ($sel !== null && $sel === $q['correct_option']) ? 1 : 0;
            $score += $ok;
            $ins->execute([$attempt['id'], $q['id'], $sel, $ok]);
        }

        $up = $pdo->prepare("UPDATE attempts
                             SET submitted_at = ?, score = ?, total = ?, time_taken_sec = ?, status = ?
                             WHERE id = ? AND status = 'in_progress'");
        $up->execute([
            date('Y-m-d H:i:s', $now), $score, count($questions), $taken,
            $timedOut ? 'timed_out' : 'submitted', $attempt['id'],
        ]);
        $pdo->commit();
    } catch (Throwable $t) {
        $pdo->rollBack();
        throw $t;
    }
}
