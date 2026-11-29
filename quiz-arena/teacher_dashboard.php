<?php
require __DIR__ . '/config.php';
$user = require_login('teacher');

// Actions: toggle publish, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $quiz = teacher_quiz($pdo, (int)($_POST['quiz_id'] ?? 0), $user['id']);
    $action = $_POST['action'] ?? '';

    if ($action === 'toggle') {
        if (!$quiz['is_published']) {
            $c = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE quiz_id = ?');
            $c->execute([$quiz['id']]);
            if ((int)$c->fetchColumn() === 0) {
                flash('Add at least one question before publishing.', 'error');
                redirect('teacher_dashboard.php');
            }
        }
        $pdo->prepare('UPDATE quizzes SET is_published = 1 - is_published WHERE id = ?')->execute([$quiz['id']]);
        flash($quiz['is_published'] ? 'Quiz unpublished.' : 'Quiz is now live!');
    } elseif ($action === 'delete') {
        $pdo->prepare('DELETE FROM quizzes WHERE id = ?')->execute([$quiz['id']]);
        flash('Quiz deleted.');
    }
    redirect('teacher_dashboard.php');
}

$st = $pdo->prepare("SELECT q.*,
        (SELECT COUNT(*) FROM questions WHERE quiz_id = q.id) AS question_count,
        (SELECT COUNT(*) FROM attempts WHERE quiz_id = q.id AND status <> 'in_progress') AS attempts,
        (SELECT ROUND(AVG(score / NULLIF(total,0)) * 100) FROM attempts WHERE quiz_id = q.id AND status <> 'in_progress') AS avg_pct
    FROM quizzes q WHERE q.teacher_id = ? ORDER BY q.created_at DESC");
$st->execute([$user['id']]);
$quizzes = $st->fetchAll();

$pageTitle = 'Teacher dashboard';
require __DIR__ . '/includes/header.php';
?>
<div class="mb-6 flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-2xl font-bold">Your quizzes</h1>
        <p class="text-sm text-stone-500">Create quizzes, add MCQs, publish, and watch results come in.</p>
    </div>
    <a href="quiz_form.php" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-800">+ New quiz</a>
</div>

<?php if (!$quizzes): ?>
    <div class="rounded-2xl border-2 border-dashed border-stone-300 p-12 text-center text-stone-500">
        You haven't created any quizzes yet. <a href="quiz_form.php" class="font-semibold text-arena-600 hover:underline">Create your first quiz</a>.
    </div>
<?php else: ?>
<div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
    <table class="w-full text-left text-sm">
        <thead class="bg-stone-50 text-xs uppercase text-stone-500">
            <tr>
                <th class="px-5 py-3">Quiz</th>
                <th class="px-5 py-3">Time</th>
                <th class="px-5 py-3">Questions</th>
                <th class="px-5 py-3">Attempts</th>
                <th class="px-5 py-3">Avg</th>
                <th class="px-5 py-3">Status</th>
                <th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
        <?php foreach ($quizzes as $q): ?>
            <tr>
                <td class="px-5 py-4 font-semibold"><?= e($q['title']) ?></td>
                <td class="px-5 py-4"><?= format_time((int)$q['time_limit_sec']) ?></td>
                <td class="px-5 py-4"><?= (int)$q['question_count'] ?></td>
                <td class="px-5 py-4"><?= (int)$q['attempts'] ?></td>
                <td class="px-5 py-4"><?= $q['avg_pct'] !== null ? (int)$q['avg_pct'] . '%' : '—' ?></td>
                <td class="px-5 py-4">
                    <?php if ($q['is_published']): ?>
                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">Live</span>
                    <?php else: ?>
                        <span class="rounded-full bg-stone-200 px-2.5 py-1 text-xs font-semibold text-stone-600">Draft</span>
                    <?php endif; ?>
                </td>
                <td class="px-5 py-4">
                    <div class="flex flex-wrap justify-end gap-2">
                        <a href="questions.php?quiz=<?= (int)$q['id'] ?>" class="rounded-md bg-arena-500 px-3 py-1.5 text-xs font-semibold text-stone-900 hover:bg-arena-400">Questions</a>
                        <a href="quiz_form.php?id=<?= (int)$q['id'] ?>" class="rounded-md border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Edit</a>
                        <a href="leaderboard.php?quiz=<?= (int)$q['id'] ?>" class="rounded-md border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50">Results</a>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                            <input type="hidden" name="action" value="toggle">
                            <button class="rounded-md border border-stone-300 px-3 py-1.5 text-xs font-medium hover:bg-stone-50"><?= $q['is_published'] ? 'Unpublish' : 'Publish' ?></button>
                        </form>
                        <form method="post" onsubmit="return confirm('Delete this quiz and all its results?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                            <input type="hidden" name="action" value="delete">
                            <button class="rounded-md border border-red-200 px-3 py-1.5 text-xs font-medium text-red-600 hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
