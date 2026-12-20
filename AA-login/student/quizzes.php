<?php
require_once __DIR__ . '/_auth.php';
$pdo = db();
$quizzes = $pdo->query("SELECT q.*,COUNT(qq.id) question_count FROM quizzes q LEFT JOIN quiz_questions qq ON qq.quiz_id=q.id WHERE q.status='published' GROUP BY q.id HAVING COUNT(qq.id)>0 ORDER BY q.created_at DESC")->fetchAll();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Available Quizzes | AADARSH ACADEMY</title>
    <link rel="stylesheet" href="../assets/css/student.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../../images/Aadarsh Academy Circular Emblem.png">
    <link rel="apple-touch-icon" href="../../images/Aadarsh Academy Circular Emblem.png">
</head>

<body>
    <header class="student-top">
        <a href="../index.php" class="brand-logo"><b>AADARSH <span>ACADEMY</span></b></a>
        <nav>
            <a href="quizzes.php" class="active">Quizzes</a>
            <a href="results.php">My results</a>
            <a href="../logout.php" class="nav-logout">Sign out</a>
        </nav>
    </header>

    <main class="student-wrap">
        <div class="page-head">
            <div class="student-eyebrow">YOUR LEARNING SPACE</div>
            <h1>Available <em>quizzes</em></h1>
            <p class="page-desc">Select an assessment below to begin your timed session.</p>
        </div>

        <div class="quiz-grid">
            <?php foreach ($quizzes as $q): ?>
            <article class="quiz-card">
                <span class="published-pill">Published</span>
                <h2><?= sh($q['title']) ?></h2>
                <p><?= sh($q['description'] ?? 'Test your knowledge.') ?></p>
                <div class="quiz-meta">
                    <span><?= (int)$q['question_count'] ?> questions</span>
                    <span>•</span>
                    <span><?= (int)$q['duration_minutes'] ?> minutes</span>
                </div>
                <a class="start-quiz" href="attempt.php?id=<?= (int)$q['id'] ?>">
                    Start quiz <span class="arrow">↗</span>
                </a>
            </article>
            <?php endforeach; ?>
            <?php if (!$quizzes): ?>
            <div class="empty-state">
                <p>No published quizzes available yet. Check back soon.</p>
            </div>
            <?php endif; ?>
        </div>
    </main>
</body>

</html>