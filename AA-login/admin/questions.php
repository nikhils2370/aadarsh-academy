<?php
require_once __DIR__ . '/_auth.php';

$pdo = db();

$quizId = (int)($_GET['quiz_id'] ?? $_POST['quiz_id'] ?? 0);

$s = $pdo->prepare('SELECT * FROM quizzes WHERE id=?');
$s->execute([$quizId]);
$quiz = $s->fetch();

if (!$quiz) {
    http_response_code(404);
    exit('Quiz not found');
}

function qgo($id, $msg)
{
    header(
        'Location: questions.php?quiz_id=' .
            $id . '&msg=' . urlencode($msg)
    );
    exit;
}

/* =========================
   DOWNLOAD SAMPLE JSON
========================= */

if (isset($_GET['sample'])) {
    $sample = [
        [
            'question_text' => 'What is HTML?',
            'option_a' => 'Programming Language',
            'option_b' => 'Markup Language',
            'option_c' => 'Database',
            'option_d' => 'Operating System',
            'correct_option' => 'B'
        ],
        [
            'question_text' => 'What does CSS stand for?',
            'option_a' => 'Cascading Style Sheets',
            'option_b' => 'Computer Style System',
            'option_c' => 'Creative Style Sheet',
            'option_d' => 'Colorful Style Sheet',
            'correct_option' => 'A'
        ]
    ];

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="sample-questions.json"');

    echo json_encode($sample, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

/* =========================
   POST ACTIONS
========================= */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = $_POST['action'] ?? '';

    try {
        /* MANUAL SAVE QUESTION */
        if ($action === 'save') {
            $id = (int)($_POST['question_id'] ?? 0);
            $v = [
                trim($_POST['question_text'] ?? ''),
                trim($_POST['option_a'] ?? ''),
                trim($_POST['option_b'] ?? ''),
                trim($_POST['option_c'] ?? ''),
                trim($_POST['option_d'] ?? ''),
                strtoupper(trim($_POST['correct_option'] ?? '')),
                1
            ];

            if (
                in_array('', array_slice($v, 0, 5), true) ||
                !in_array($v[5], ['A', 'B', 'C', 'D'], true)
            ) {
                qgo($quizId, 'invalid');
            }

            if ($id) {
                $v[] = $id;
                $v[] = $quizId;
                $s = $pdo->prepare(
                    'UPDATE quiz_questions
                     SET question_text=?, option_a=?, option_b=?, option_c=?, option_d=?, correct_option=?, marks=?
                     WHERE id=? AND quiz_id=?'
                );
            } else {
                $v[] = $quizId;
                $s = $pdo->prepare(
                    'INSERT INTO quiz_questions
                     (question_text, option_a, option_b, option_c, option_d, correct_option, marks, quiz_id)
                     VALUES(?,?,?,?,?,?,?,?)'
                );
            }

            $s->execute($v);
            qgo($quizId, 'saved');
        }

        /* JSON BULK IMPORT */
        if ($action === 'import_json') {
            if (!isset($_FILES['json_file']) || $_FILES['json_file']['error'] !== UPLOAD_ERR_OK) {
                qgo($quizId, 'upload_error');
            }

            $file = $_FILES['json_file'];

            if ($file['size'] > 2 * 1024 * 1024) {
                qgo($quizId, 'file_size');
            }

            $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if ($extension !== 'json') {
                qgo($quizId, 'invalid_file');
            }

            $content = file_get_contents($file['tmp_name']);
            $data = json_decode($content, true);

            if (
                json_last_error() !== JSON_ERROR_NONE ||
                !is_array($data) ||
                !array_is_list($data) ||
                count($data) === 0
            ) {
                qgo($quizId, 'invalid_json');
            }

            $rows = [];
            foreach ($data as $q) {
                if (!is_array($q)) qgo($quizId, 'invalid_json');

                $fields = ['question_text', 'option_a', 'option_b', 'option_c', 'option_d', 'correct_option'];
                foreach ($fields as $field) {
                    if (!isset($q[$field]) || !is_string($q[$field]) || trim($q[$field]) === '') {
                        qgo($quizId, 'invalid_json');
                    }
                }

                $correct = strtoupper(trim($q['correct_option']));
                if (!in_array($correct, ['A', 'B', 'C', 'D'], true)) {
                    qgo($quizId, 'invalid_json');
                }

                $rows[] = [
                    trim($q['question_text']),
                    trim($q['option_a']),
                    trim($q['option_b']),
                    trim($q['option_c']),
                    trim($q['option_d']),
                    $correct,
                    1,
                    $quizId
                ];
            }

            $pdo->beginTransaction();
            $insert = $pdo->prepare(
                'INSERT INTO quiz_questions
                (question_text, option_a, option_b, option_c, option_d, correct_option, marks, quiz_id)
                VALUES(?,?,?,?,?,?,?,?)'
            );
            foreach ($rows as $row) {
                $insert->execute($row);
            }
            $pdo->commit();
            qgo($quizId, 'imported');
        }

        /* DELETE QUESTION */
        if ($action === 'delete') {
            $s = $pdo->prepare('DELETE FROM quiz_questions WHERE id=? AND quiz_id=?');
            $s->execute([(int)($_POST['question_id'] ?? 0), $quizId]);
            qgo($quizId, 'deleted');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log($e->getMessage());
        qgo($quizId, 'error');
    }
}

/* =========================
   GET QUESTIONS
========================= */

$s = $pdo->prepare('SELECT * FROM quiz_questions WHERE quiz_id=? ORDER BY id');
$s->execute([$quizId]);
$questions = $s->fetchAll();

$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare('SELECT * FROM quiz_questions WHERE id=? AND quiz_id=?');
    $s->execute([(int)$_GET['edit'], $quizId]);
    $edit = $s->fetch();
}

$pageTitle = 'Quiz Questions';
$activePage = 'quizzes';

require __DIR__ . '/_layout_top.php';
?>

<section class="page-heading">
    <div>
        <div class="eyebrow">QUIZ BUILDER</div>
        <h1>Manage <em>questions</em></h1>
        <p><?= h($quiz['title']) ?> · <?= count($questions) ?> questions</p>
    </div>

    <div class="action-row">
        <button type="button" class="button button-light" id="openJsonModal">
            ↑ Import JSON
        </button>
        <button type="button" class="button button-primary" id="openManualModal">
            ＋ Add Question
        </button>
        <a class="button button-light" href="quizzes.php">
            ← Back to quizzes
        </a>
    </div>
</section>

<?php
$msgs = [
    'saved' => 'Question saved successfully.',
    'deleted' => 'Question deleted successfully.',
    'imported' => 'JSON questions imported successfully.',
    'invalid' => 'Enter all question details.',
    'upload_error' => 'Please select a JSON file.',
    'file_size' => 'Maximum file size is 2 MB.',
    'invalid_file' => 'Only .json files are allowed.',
    'invalid_json' => 'Invalid JSON format or missing question fields.',
    'error' => 'Something went wrong. Please try again.'
];
$m = $_GET['msg'] ?? '';
if (isset($msgs[$m])):
?>
<div class="notice <?= in_array($m, ['saved', 'deleted', 'imported'], true) ? 'success' : 'error' ?>">
    <?= h($msgs[$m]) ?>
</div>
<?php endif; ?>

<!-- QUESTION BANK (Only visible by default) -->
<section class="content-card">
    <div class="section-head">
        <div>
            <div class="eyebrow">ALL QUESTIONS</div>
            <h2>Question bank <span class="count-pill"><?= count($questions) ?></span></h2>
        </div>
    </div>

    <?php foreach ($questions as $i => $q): ?>
    <article class="question-item">
        <div>
            <b><?= $i + 1 ?>. <?= h($q['question_text']) ?></b>
            <p>
                A. <?= h($q['option_a']) ?> · B. <?= h($q['option_b']) ?><br>
                C. <?= h($q['option_c']) ?> · D. <?= h($q['option_d']) ?>
            </p>
            <small>Correct: <?= h($q['correct_option']) ?> · 1 Mark</small>
        </div>
        <div class="action-row">
            <a class="table-action" href="?quiz_id=<?= $quizId ?>&edit=<?= (int)$q['id'] ?>">Edit</a>
            <form method="post" onsubmit="return confirm('Delete question?')">
                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="quiz_id" value="<?= $quizId ?>">
                <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                <button class="table-action danger">Delete</button>
            </form>
        </div>
    </article>
    <?php endforeach; ?>

    <?php if (!$questions): ?>
    <p class="empty-state">No questions added yet. Use the buttons above to add or import questions.</p>
    <?php endif; ?>
</section>

<!-- JSON UPLOAD MODAL -->
<div class="admin-modal-backdrop" id="jsonModal" role="dialog" aria-modal="true" aria-labelledby="jsonModalTitle"
    hidden>
    <div class="admin-modal-card">
        <button type="button" class="modal-close" data-close="jsonModal" aria-label="Close">×</button>
        <div class="eyebrow">BULK IMPORT</div>
        <h2 id="jsonModalTitle">Import Questions from JSON</h2>
        <p class="modal-desc">Upload a JSON file to add multiple questions at once. Each question carries 1 mark.</p>

        <form method="post" enctype="multipart/form-data" class="admin-form">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="import_json">
            <input type="hidden" name="quiz_id" value="<?= $quizId ?>">

            <label>
                Select JSON File
                <input type="file" name="json_file" accept=".json,application/json" required>
            </label>
            <small class="muted">Supported format: JSON | Maximum size: 2 MB</small>

            <div class="form-actions action-row">
                <button type="submit" class="button button-primary">Upload Questions ↑</button>
                <a class="button button-light" href="?quiz_id=<?= $quizId ?>&sample=1">Download Sample JSON</a>
            </div>
        </form>
    </div>
</div>

<!-- MANUAL QUESTION MODAL -->
<div class="admin-modal-backdrop <?= $edit ? 'is-open' : '' ?>" id="manualModal" role="dialog" aria-modal="true"
    aria-labelledby="manualModalTitle" <?= $edit ? '' : 'hidden' ?>>
    <div class="admin-modal-card admin-modal-wide">
        <button type="button" class="modal-close" data-close="manualModal" aria-label="Close">×</button>
        <div class="eyebrow">MANUAL ENTRY</div>
        <h2 id="manualModalTitle"><?= $edit ? 'Edit question' : 'Add question' ?></h2>

        <form method="post" class="admin-form form-grid">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="quiz_id" value="<?= $quizId ?>">
            <input type="hidden" name="question_id" value="<?= (int)($edit['id'] ?? 0) ?>">

            <label class="span-2">
                Question
                <input name="question_text" value="<?= h($edit['question_text'] ?? '') ?>" required>
            </label>

            <?php foreach (['a', 'b', 'c', 'd'] as $o): ?>
            <label>
                Option <?= strtoupper($o) ?>
                <input name="option_<?= $o ?>" value="<?= h($edit['option_' . $o] ?? '') ?>" required>
            </label>
            <?php endforeach; ?>

            <label>
                Correct option
                <select name="correct_option">
                    <?php foreach (['A', 'B', 'C', 'D'] as $o): ?>
                    <option value="<?= $o ?>" <?= ($edit['correct_option'] ?? 'A') === $o ? 'selected' : '' ?>>
                        <?= $o ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="form-actions">
                <button class="button button-primary">Save question ↗</button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const jsonModal = document.getElementById('jsonModal');
    const manualModal = document.getElementById('manualModal');

    function openModal(modal) {
        modal.hidden = false;
        requestAnimationFrame(() => modal.classList.add('is-open'));
    }

    function closeModal(modal) {
        modal.classList.remove('is-open');
        setTimeout(() => {
            if (!modal.classList.contains('is-open')) modal.hidden = true;
        }, 180);
    }

    document.getElementById('openJsonModal').addEventListener('click', () => openModal(jsonModal));
    document.getElementById('openManualModal').addEventListener('click', () => openModal(manualModal));

    document.querySelectorAll('[data-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(document.getElementById(btn.dataset.close)));
    });

    [jsonModal, manualModal].forEach((modal) => {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal(modal);
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key !== 'Escape') return;
        if (!jsonModal.hidden) closeModal(jsonModal);
        if (!manualModal.hidden) closeModal(manualModal);
    });
})();
</script>

<?php require __DIR__ . '/_layout_bottom.php'; ?>