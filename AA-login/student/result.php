<?php
require_once __DIR__ . '/_auth.php';
$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT a.*,q.title FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id WHERE a.id=? AND a.user_id=? AND a.status IN('submitted','expired')");
$s->execute([$id, (int)$_SESSION['user_id']]);
$a = $s->fetch();
if (!$a) exit('Result not found.');
$pct = (float)$a['total_marks'] > 0 ? round((float)$a['score'] / (float)$a['total_marks'] * 100, 1) : 0;
$s = $pdo->prepare('SELECT aa.*,q.* FROM quiz_attempt_answers aa JOIN quiz_questions q ON q.id=aa.question_id WHERE aa.attempt_id=? ORDER BY q.id');
$s->execute([$id]);
$answers = $s->fetchAll();
$passed = $pct >= 40;
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Quiz Result | AADARSH ACADEMY</title>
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
            <div class="student-eyebrow">QUIZ COMPLETED</div>
            <h1>Your <em>result</em></h1>
        </div>

        <section class="result-hero">
            <span class="result-badge <?= $passed ? 'badge-pass' : 'badge-retry' ?>">
                <?= $passed ? 'PASSED' : 'KEEP PRACTISING' ?>
            </span>
            <strong class="result-percent"><?= $pct ?>%</strong>
            <p class="result-score">
                <?= number_format((float)$a['score'], 2) ?> / <?= number_format((float)$a['total_marks'], 2) ?> marks
            </p>
        </section>

        <h2 class="section-title">Answer review</h2>

        <div class="review-list">
            <?php foreach ($answers as $i => $r): $isCorrect = (int)$r['is_correct'] === 1; ?>
            <article class="question-card review-card <?= $isCorrect ? 'is-correct' : 'is-incorrect' ?>">
                <div class="review-top">
                    <b>Q<?= $i + 1 ?>. <?= sh($r['question_text']) ?></b>
                    <span class="status-tag <?= $isCorrect ? 'tag-pass' : 'tag-fail' ?>">
                        <?= $isCorrect ? 'Correct' : 'Incorrect' ?>
                    </span>
                </div>
                <p>
                    Your answer: <strong><?= sh($r['selected_option'] ?: 'Not answered') ?></strong>
                    <span class="dot-sep">·</span>
                    Correct answer: <strong class="correct-text"><?= sh($r['correct_option']) ?></strong>
                </p>
            </article>
            <?php endforeach; ?>
        </div>

        <div class="footer-action">
            <a class="start-quiz action-fit" href="quizzes.php">Back to quizzes ↗</a>
        </div>
    </main>
</body>

</html>