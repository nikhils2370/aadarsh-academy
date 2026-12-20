<?php
require_once __DIR__ . '/_auth.php';
$pdo = db();
$s = $pdo->prepare('SELECT r.*,q.title FROM quiz_results r JOIN quizzes q ON q.id=r.quiz_id WHERE r.user_id=? ORDER BY r.submitted_at DESC');
$s->execute([(int)$_SESSION['user_id']]);
$rows = $s->fetchAll();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>My Results | AADARSH ACADEMY</title>
    <link rel="stylesheet" href="../assets/css/student.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../../images/Aadarsh Academy Circular Emblem.png">
    <link rel="apple-touch-icon" href="../../images/Aadarsh Academy Circular Emblem.png">
</head>

<body>
    <header class="student-top">
        <a href="../index.php" class="brand-logo"><b>AADARSH <span>ACADEMY</span></b></a>
        <nav>
            <a href="quizzes.php">Quizzes</a>
            <a href="results.php" class="active">My results</a>
            <a href="../logout.php" class="nav-logout">Sign out</a>
        </nav>
    </header>

    <main class="student-wrap">
        <div class="page-head">
            <div class="student-eyebrow">PERFORMANCE HISTORY</div>
            <h1>My <em>results</em></h1>
        </div>

        <?php if ($rows): ?>
        <div class="results-list">
            <?php foreach ($rows as $r):
                    $p = (float)$r['total_marks'] ? round((float)$r['score'] / (float)$r['total_marks'] * 100, 1) : 0;
                    $passed = $p >= 40;
                ?>
            <article class="result-row">
                <div class="result-info">
                    <b><?= sh($r['title']) ?></b>
                </div>
                <div class="result-metrics">
                    <span class="score-fraction"><?= sh($r['score']) ?> / <?= sh($r['total_marks']) ?></span>
                    <span class="pct-pill <?= $passed ? 'tag-pass' : 'tag-fail' ?>"><?= $p ?>%</span>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <p>No results yet. Take your first quiz to see your performance here.</p>
            <a class="start-quiz action-fit" href="quizzes.php">Browse quizzes ↗</a>
        </div>
        <?php endif; ?>
    </main>
</body>

</html>