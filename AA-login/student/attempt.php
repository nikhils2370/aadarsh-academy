<?php
require_once __DIR__ . '/_auth.php';
$pdo = db();
$uid = (int)$_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
        http_response_code(419);
        exit('Refresh and try again.');
    }
    $aid = (int)($_POST['attempt_id'] ?? 0);
    $s = $pdo->prepare("SELECT a.*,q.title,q.duration_minutes FROM quiz_attempts a JOIN quizzes q ON q.id=a.quiz_id WHERE a.id=? AND a.user_id=?");
    $s->execute([$aid, $uid]);
    $a = $s->fetch();
    if (!$a || $a['status'] !== 'in_progress') exit('Attempt not active.');
    $expired = (time() - strtotime($a['started_at'])) > ((int)$a['duration_minutes'] * 60 + 15);
    $s = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id=? ORDER BY id');
    $s->execute([(int)$a['quiz_id']]);
    $qs = $s->fetchAll();
    $score = 0;
    $total = 0;
    try {
        $pdo->beginTransaction();
        $ins = $pdo->prepare('INSERT INTO quiz_attempt_answers(attempt_id,question_id,selected_option,is_correct,marks_awarded) VALUES(?,?,?,?,?)');
        foreach ($qs as $q) {
            $total += 1;
            $sel = $_POST['answers'][$q['id']] ?? '';
            if (!in_array($sel, ['A', 'B', 'C', 'D'], true)) $sel = '';
            $ok = !$expired && $sel !== '' && $sel === $q['correct_option'];
            $mark = $ok ? 1 : 0;
            $score += $mark;
            $ins->execute([$aid, $q['id'], $sel ?: null, $ok ? 1 : 0, $mark]);
        }
        $up = $pdo->prepare("UPDATE quiz_attempts SET status=?,submitted_at=NOW(),score=?,total_marks=? WHERE id=?");
        $up->execute([$expired ? 'expired' : 'submitted', $score, $total, $aid]);
        $ins = $pdo->prepare('INSERT INTO quiz_results(quiz_id,user_id,score,total_marks,submitted_at) VALUES(?,?,?,?,NOW())');
        $ins->execute([$a['quiz_id'], $uid, $score, $total]);
        $pdo->commit();
        header('Location: result.php?id=' . $aid);
        exit;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage());
        exit('Could not submit quiz.');
    }
}
$quizId = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT * FROM quizzes WHERE id=? AND status='published'");
$s->execute([$quizId]);
$quiz = $s->fetch();
if (!$quiz) exit('Quiz unavailable.');
$s = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id=? ORDER BY id');
$s->execute([$quizId]);
$questions = $s->fetchAll();
if (!$questions) exit('No questions in this quiz.');
$s = $pdo->prepare("SELECT * FROM quiz_attempts WHERE quiz_id=? AND user_id=? AND status='in_progress' ORDER BY id DESC LIMIT 1");
$s->execute([$quizId, $uid]);
$attempt = $s->fetch();
if (!$attempt) {
    $s = $pdo->prepare('INSERT INTO quiz_attempts(quiz_id,user_id) VALUES(?,?)');
    $s->execute([$quizId, $uid]);
    $attemptId = (int)$pdo->lastInsertId();
    $start = time();
} else {
    $attemptId = (int)$attempt['id'];
    $start = strtotime($attempt['started_at']);
}
$deadline = $start + (int)$quiz['duration_minutes'] * 60;
if (time() >= $deadline) {
    $_POST = ['attempt_id' => $attemptId, 'csrf_token' => $_SESSION['csrf_token'], 'answers' => []];
    $_SERVER['REQUEST_METHOD'] = 'POST';
    require __FILE__;
    exit;
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0D1B2A">
    <title><?= sh($quiz['title']) ?> | AADARSH ACADEMY</title>
    <link rel="stylesheet" href="../assets/css/student.css">
</head>

<body>
    <header class="student-top">
        <b class="brand-logo">AADARSH <span>ACADEMY</span></b>
        <div class="timer-box">TIME LEFT <strong id="timer">00:00</strong></div>
    </header>

    <main class="exam-wrap">
        <div class="exam-head">
            <div class="student-eyebrow">LIVE ASSESSMENT</div>
            <h1><?= sh($quiz['title']) ?></h1>
            <p class="exam-meta"><?= count($questions) ?> questions · <?= (int)$quiz['duration_minutes'] ?> minutes</p>
        </div>

        <form method="post" id="exam">
            <input type="hidden" name="csrf_token" value="<?= sh($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="attempt_id" value="<?= $attemptId ?>">

            <?php foreach ($questions as $i => $q): ?>
            <section class="question-card">
                <span class="question-num">QUESTION <?= $i + 1 ?></span>
                <h2><?= sh($q['question_text']) ?></h2>
                <div class="options-list">
                    <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $field): ?>
                    <label class="answer-option">
                        <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $letter ?>">
                        <span class="option-key"><?= $letter ?></span>
                        <span class="option-text"><?= sh($q[$field]) ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endforeach; ?>

            <div class="exam-submit-bar">
                <button class="start-quiz" type="button" id="openSubmitModal">
                    Submit quiz ↗
                </button>
            </div>
        </form>
    </main>

    <!-- Custom Center Submit Modal -->
    <div class="quiz-modal-backdrop" id="submitModal" role="dialog" aria-modal="true" aria-labelledby="submitModalTitle"
        hidden>
        <div class="quiz-modal-card">
            <div class="quiz-modal-logo" aria-hidden="true">A</div>
            <div class="quiz-modal-brand">AADARSH ACADEMY</div>
            <h2 id="submitModalTitle">Submit your quiz?</h2>
            <p id="submitModalMeta">
                You have answered <strong id="answeredCount">0</strong> of <strong><?= count($questions) ?></strong>
                questions. Once submitted, you cannot change your answers.
            </p>
            <div class="quiz-modal-actions">
                <button type="button" class="modal-btn modal-cancel" id="cancelSubmitBtn">Cancel</button>
                <button type="button" class="modal-btn modal-confirm" id="confirmSubmitBtn">OK, Submit ↗</button>
            </div>
        </div>
    </div>

    <script>
    const end = <?= $deadline ?> * 1000;
    const form = document.getElementById('exam');
    const el = document.getElementById('timer');
    const timerBox = document.querySelector('.timer-box');
    const modal = document.getElementById('submitModal');
    const openBtn = document.getElementById('openSubmitModal');
    const cancelBtn = document.getElementById('cancelSubmitBtn');
    const confirmBtn = document.getElementById('confirmSubmitBtn');
    const answeredEl = document.getElementById('answeredCount');
    let submitted = false;

    function countAnswered() {
        const names = new Set();
        form.querySelectorAll('input[type="radio"]:checked').forEach((r) => names.add(r.name));
        return names.size;
    }

    function openModal() {
        answeredEl.textContent = String(countAnswered());
        modal.hidden = false;
        requestAnimationFrame(() => modal.classList.add('is-open'));
        cancelBtn.focus();
    }

    function closeModal() {
        modal.classList.remove('is-open');
        setTimeout(() => {
            if (!modal.classList.contains('is-open')) modal.hidden = true;
        }, 180);
        openBtn.focus();
    }

    openBtn.addEventListener('click', openModal);
    cancelBtn.addEventListener('click', closeModal);

    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) closeModal();
    });

    confirmBtn.addEventListener('click', () => {
        if (submitted) return;
        submitted = true;
        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Submitting...';
        form.submit();
    });

    function tick() {
        const n = Math.max(0, Math.floor((end - Date.now()) / 1000));
        el.textContent =
            String(Math.floor(n / 60)).padStart(2, '0') + ':' +
            String(n % 60).padStart(2, '0');

        if (n <= 60 && timerBox) timerBox.classList.add('is-urgent');

        if (n === 0 && !submitted) {
            submitted = true;
            form.submit();
        }
    }

    tick();
    setInterval(tick, 1000);
    </script>
</body>

</html>