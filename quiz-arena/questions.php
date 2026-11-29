<?php
require __DIR__ . '/config.php';
$user = require_login('teacher');

$quiz = teacher_quiz($pdo, (int)($_GET['quiz'] ?? 0), $user['id']);
$qid  = (int)$quiz['id'];
$errors = [];
$blank = ['id' => 0, 'question_text' => '', 'option_a' => '', 'option_b' => '', 'option_c' => '', 'option_d' => '', 'correct_option' => 'A'];
$form = $blank;

// Load a question for editing
if (isset($_GET['edit'])) {
    $st = $pdo->prepare('SELECT * FROM questions WHERE id = ? AND quiz_id = ?');
    $st->execute([(int)$_GET['edit'], $qid]);
    $form = $st->fetch() ?: $blank;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        $pdo->prepare('DELETE FROM questions WHERE id = ? AND quiz_id = ?')->execute([(int)$_POST['question_id'], $qid]);
        // Unpublish if the quiz is now empty
        $c = $pdo->prepare('SELECT COUNT(*) FROM questions WHERE quiz_id = ?');
        $c->execute([$qid]);
        if ((int)$c->fetchColumn() === 0) {
            $pdo->prepare('UPDATE quizzes SET is_published = 0 WHERE id = ?')->execute([$qid]);
        }
        flash('Question deleted.');
        redirect('questions.php?quiz=' . $qid);
    }

    $form = [
        'id'             => (int)($_POST['question_id'] ?? 0),
        'question_text'  => trim($_POST['question_text'] ?? ''),
        'option_a'       => trim($_POST['option_a'] ?? ''),
        'option_b'       => trim($_POST['option_b'] ?? ''),
        'option_c'       => trim($_POST['option_c'] ?? ''),
        'option_d'       => trim($_POST['option_d'] ?? ''),
        'correct_option' => $_POST['correct_option'] ?? '',
    ];

    if ($form['question_text'] === '') $errors[] = 'Enter the question.';
    foreach (['a', 'b', 'c', 'd'] as $o) {
        if ($form['option_' . $o] === '') $errors[] = 'Option ' . strtoupper($o) . ' cannot be empty.';
        elseif (mb_strlen($form['option_' . $o]) > 255) $errors[] = 'Option ' . strtoupper($o) . ' is too long (max 255).';
    }
    if (!in_array($form['correct_option'], ['A', 'B', 'C', 'D'], true)) $errors[] = 'Pick the correct answer.';

    if (!$errors) {
        $vals = [$form['question_text'], $form['option_a'], $form['option_b'], $form['option_c'], $form['option_d'], $form['correct_option']];
        if ($form['id']) {
            $st = $pdo->prepare('UPDATE questions SET question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?
                                 WHERE id = ? AND quiz_id = ?');
            $st->execute([...$vals, $form['id'], $qid]);
            flash('Question updated.');
        } else {
            $pos = $pdo->prepare('SELECT COALESCE(MAX(position), 0) + 1 FROM questions WHERE quiz_id = ?');
            $pos->execute([$qid]);
            $st = $pdo->prepare('INSERT INTO questions (quiz_id, question_text, option_a, option_b, option_c, option_d, correct_option, position)
                                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $st->execute([$qid, ...$vals, (int)$pos->fetchColumn()]);
            flash('Question added.');
        }
        redirect('questions.php?quiz=' . $qid);
    }
}

$st = $pdo->prepare('SELECT * FROM questions WHERE quiz_id = ? ORDER BY position, id');
$st->execute([$qid]);
$questions = $st->fetchAll();

$ac = $pdo->prepare("SELECT COUNT(*) FROM attempts WHERE quiz_id = ?");
$ac->execute([$qid]);
$hasAttempts = (int)$ac->fetchColumn() > 0;

$pageTitle = 'Questions · ' . $quiz['title'];
require __DIR__ . '/includes/header.php';
?>
<a href="teacher_dashboard.php" class="text-sm text-stone-500 hover:text-stone-800">← Back to dashboard</a>
<div class="mt-3 mb-6 flex flex-wrap items-end justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold"><?= e($quiz['title']) ?></h1>
        <p class="text-sm text-stone-500"><?= count($questions) ?> questions · ⏱ <?= format_time((int)$quiz['time_limit_sec']) ?> ·
            <?= $quiz['is_published'] ? '<span class="font-semibold text-emerald-600">Live</span>' : '<span class="font-semibold text-stone-500">Draft</span>' ?></p>
    </div>
</div>

<?php if ($hasAttempts): ?>
    <p class="mb-6 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800">Students have already attempted this quiz. Editing questions won't change scores already recorded.</p>
<?php endif; ?>

<div class="grid gap-8 lg:grid-cols-5">
    <!-- Question form -->
    <section class="lg:col-span-2">
        <div class="sticky top-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-stone-200">
            <h2 class="text-lg font-bold"><?= $form['id'] ? 'Edit question' : 'Add a question' ?></h2>
            <?php if ($errors): ?>
                <ul class="mt-3 list-disc rounded-lg bg-red-50 py-3 pl-8 pr-4 text-sm text-red-700">
                    <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>
            <form method="post" action="questions.php?quiz=<?= $qid ?>" class="mt-4 space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="question_id" value="<?= (int)$form['id'] ?>">
                <div>
                    <label class="block text-sm font-medium">Question</label>
                    <textarea name="question_text" rows="3" required class="mt-1 w-full rounded-lg border border-stone-300 px-3 py-2 focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100"><?= e($form['question_text']) ?></textarea>
                </div>
                <div class="space-y-2">
                    <span class="block text-sm font-medium">Options <span class="text-stone-400">(select the correct one)</span></span>
                    <?php foreach (['A', 'B', 'C', 'D'] as $L): ?>
                        <label class="flex items-center gap-2">
                            <input type="radio" name="correct_option" value="<?= $L ?>" <?= $form['correct_option'] === $L ? 'checked' : '' ?> class="h-4 w-4 accent-emerald-600" title="Mark as correct">
                            <span class="w-5 text-sm font-bold text-stone-500"><?= $L ?></span>
                            <input name="option_<?= strtolower($L) ?>" value="<?= e($form['option_' . strtolower($L)]) ?>" required maxlength="255" class="flex-1 rounded-lg border border-stone-300 px-3 py-2 text-sm focus:border-arena-500 focus:outline-none focus:ring-2 focus:ring-arena-100">
                        </label>
                    <?php endforeach; ?>
                </div>
                <div class="flex gap-2">
                    <button class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-semibold text-white hover:bg-stone-800"><?= $form['id'] ? 'Save question' : 'Add question' ?></button>
                    <?php if ($form['id']): ?>
                        <a href="questions.php?quiz=<?= $qid ?>" class="rounded-lg border border-stone-300 px-4 py-2 text-sm font-medium hover:bg-stone-50">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </section>

    <!-- Question list -->
    <section class="space-y-4 lg:col-span-3">
        <?php if (!$questions): ?>
            <div class="rounded-2xl border-2 border-dashed border-stone-300 p-10 text-center text-stone-500">No questions yet. Add your first one on the left.</div>
        <?php endif; ?>
        <?php foreach ($questions as $i => $q): ?>
            <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-stone-200 <?= (int)$form['id'] === (int)$q['id'] ? 'ring-2 ring-arena-500' : '' ?>">
                <div class="flex items-start justify-between gap-4">
                    <p class="font-semibold"><span class="text-stone-400">Q<?= $i + 1 ?>.</span> <?= nl2br(e($q['question_text'])) ?></p>
                    <div class="flex shrink-0 gap-2">
                        <a href="questions.php?quiz=<?= $qid ?>&edit=<?= (int)$q['id'] ?>" class="rounded-md border border-stone-300 px-2.5 py-1 text-xs font-medium hover:bg-stone-50">Edit</a>
                        <form method="post" action="questions.php?quiz=<?= $qid ?>" onsubmit="return confirm('Delete this question?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                            <button class="rounded-md border border-red-200 px-2.5 py-1 text-xs font-medium text-red-600 hover:bg-red-50">Delete</button>
                        </form>
                    </div>
                </div>
                <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                    <?php foreach (['A', 'B', 'C', 'D'] as $L):
                        $correct = $q['correct_option'] === $L; ?>
                        <li class="rounded-lg px-3 py-2 text-sm <?= $correct ? 'bg-emerald-50 font-semibold text-emerald-800 ring-1 ring-emerald-200' : 'bg-stone-50' ?>">
                            <span class="mr-1 font-bold"><?= $L ?>.</span> <?= e($q['option_' . strtolower($L)]) ?> <?= $correct ? '✓' : '' ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
