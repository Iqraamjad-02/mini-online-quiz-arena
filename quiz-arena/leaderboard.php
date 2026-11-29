<?php
require __DIR__ . '/config.php';
$user = current_user();

$quizId = (int)($_GET['quiz'] ?? 0);

$all = $pdo->query('SELECT id, title FROM quizzes WHERE is_published = 1 ORDER BY title')->fetchAll();

$quiz = null;
if ($quizId) {
    $st = $pdo->prepare('SELECT * FROM quizzes WHERE id = ?');
    $st->execute([$quizId]);
    $quiz = $st->fetch();
    // Drafts are only visible to their owner
    if (!$quiz || (!$quiz['is_published'] && !($user && (int)$quiz['teacher_id'] === $user['id']))) {
        flash('Quiz not found.', 'error');
        redirect('leaderboard.php');
    }
    $isOwner = $user && (int)$quiz['teacher_id'] === $user['id'];

    $st = $pdo->prepare("SELECT a.id, a.score, a.total, a.time_taken_sec, a.submitted_at, a.status, a.student_id, u.name
                         FROM attempts a JOIN users u ON u.id = a.student_id
                         WHERE a.quiz_id = ? AND a.status <> 'in_progress'
                         ORDER BY a.score DESC, a.time_taken_sec ASC, a.submitted_at ASC
                         LIMIT 100");
    $st->execute([$quizId]);
    $rows = $st->fetchAll();
} else {
    // Overall: total correct answers across all published quizzes
    $rows = $pdo->query("SELECT u.id AS student_id, u.name,
                                SUM(a.score) AS score, SUM(a.total) AS total,
                                COUNT(*) AS quizzes, SUM(a.time_taken_sec) AS time_taken_sec
                         FROM attempts a
                         JOIN users u ON u.id = a.student_id
                         JOIN quizzes q ON q.id = a.quiz_id AND q.is_published = 1
                         WHERE a.status <> 'in_progress'
                         GROUP BY u.id, u.name
                         ORDER BY score DESC, time_taken_sec ASC
                         LIMIT 100")->fetchAll();
}

$medals = ['🥇', '🥈', '🥉'];
$pageTitle = 'Leaderboard';
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto max-w-4xl">
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold">🏆 Leaderboard</h1>
            <p class="text-sm text-stone-500"><?= $quiz ? e($quiz['title']) . ' · ranked by score, then fastest time' : 'Overall · total correct answers across all quizzes' ?></p>
        </div>
        <form method="get">
            <select name="quiz" onchange="this.form.submit()" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm">
                <option value="0">Overall ranking</option>
                <?php foreach ($all as $q): ?>
                    <option value="<?= (int)$q['id'] ?>" <?= $quizId === (int)$q['id'] ? 'selected' : '' ?>><?= e($q['title']) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <?php if (!$rows): ?>
        <div class="rounded-2xl border-2 border-dashed border-stone-300 p-12 text-center text-stone-500">No scores yet. Be the first on the board!</div>
    <?php else: ?>

    <!-- Podium -->
    <div class="mb-6 grid grid-cols-3 items-end gap-3">
        <?php foreach ([1, 0, 2] as $i): if (!isset($rows[$i])) { echo '<div></div>'; continue; } $p = $rows[$i]; ?>
            <div class="rounded-2xl bg-white p-4 text-center shadow-sm ring-1 ring-stone-200 <?= $i === 0 ? 'pb-8 ring-2 ring-arena-400' : '' ?>">
                <p class="text-3xl"><?= $medals[$i] ?></p>
                <p class="mt-1 truncate font-bold"><?= e($p['name']) ?></p>
                <p class="text-sm text-stone-500"><?= (int)$p['score'] ?>/<?= (int)$p['total'] ?> · <?= format_time((int)$p['time_taken_sec']) ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="overflow-x-auto rounded-2xl bg-white shadow-sm ring-1 ring-stone-200">
        <table class="w-full text-left text-sm">
            <thead class="bg-stone-50 text-xs uppercase text-stone-500">
                <tr>
                    <th class="px-5 py-3">Rank</th>
                    <th class="px-5 py-3">Student</th>
                    <th class="px-5 py-3">Score</th>
                    <th class="px-5 py-3">Accuracy</th>
                    <th class="px-5 py-3"><?= $quiz ? 'Time' : 'Total time' ?></th>
                    <?php if (!$quiz): ?><th class="px-5 py-3">Quizzes</th><?php endif; ?>
                    <?php if ($quiz && $isOwner): ?><th class="px-5 py-3"></th><?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
            <?php foreach ($rows as $i => $r):
                $me  = $user && (int)$r['student_id'] === $user['id'];
                $acc = $r['total'] > 0 ? round($r['score'] / $r['total'] * 100) : 0; ?>
                <tr class="<?= $me ? 'bg-arena-50 font-semibold' : '' ?>">
                    <td class="px-5 py-3"><?= $medals[$i] ?? '#' . ($i + 1) ?></td>
                    <td class="px-5 py-3"><?= e($r['name']) ?><?= $me ? ' <span class="text-xs text-arena-600">(you)</span>' : '' ?>
                        <?php if (($r['status'] ?? '') === 'timed_out'): ?><span class="ml-1 rounded bg-red-100 px-1.5 text-xs text-red-700">timed out</span><?php endif; ?>
                    </td>
                    <td class="px-5 py-3"><?= (int)$r['score'] ?> / <?= (int)$r['total'] ?></td>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-2">
                            <div class="h-1.5 w-20 overflow-hidden rounded-full bg-stone-200"><div class="h-full bg-arena-500" style="width: <?= $acc ?>%"></div></div>
                            <?= $acc ?>%
                        </div>
                    </td>
                    <td class="px-5 py-3 font-mono"><?= format_time((int)$r['time_taken_sec']) ?></td>
                    <?php if (!$quiz): ?><td class="px-5 py-3"><?= (int)$r['quizzes'] ?></td><?php endif; ?>
                    <?php if ($quiz && $isOwner): ?><td class="px-5 py-3 text-right"><a href="result.php?attempt=<?= (int)$r['id'] ?>" class="text-xs font-medium text-arena-600 hover:underline">View answers</a></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
