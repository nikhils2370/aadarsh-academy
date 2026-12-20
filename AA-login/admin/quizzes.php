<?php
require_once __DIR__ . '/_auth.php';
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $title = trim((string)($_POST['title'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $duration = max(1, min(300, (int)($_POST['duration_minutes'] ?? 30)));
            if ($title === '' || mb_strlen($title) > 160) redirect_admin('quizzes.php', 'invalid');
            $s = $pdo->prepare('INSERT INTO quizzes(title,description,duration_minutes,total_marks,status,created_by) VALUES(?,?,?,1,?,?)');
            $s->execute([$title, $description, $duration, (string)($_POST['status'] ?? 'draft') === 'published' ? 'published' : 'draft', (int)$_SESSION['user_id']]);
            redirect_admin('quizzes.php', 'created');
        }
        if ($action === 'status') {
            $id = (int)($_POST['quiz_id'] ?? 0);
            $s = $pdo->prepare("UPDATE quizzes SET status=IF(status='published','draft','published') WHERE id=?");
            $s->execute([$id]);
            redirect_admin('quizzes.php', 'updated');
        }
        if ($action === 'delete') {
            $id = (int)($_POST['quiz_id'] ?? 0);
            $s = $pdo->prepare('DELETE FROM quizzes WHERE id=?');
            $s->execute([$id]);
            redirect_admin('quizzes.php', 'deleted');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        redirect_admin('quizzes.php', 'error');
    }
}
$quizzes = $pdo->query("SELECT q.*, (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id=q.id) AS question_count,u.full_name AS creator,(SELECT COUNT(*) FROM quiz_results r WHERE r.quiz_id=q.id) AS attempts FROM quizzes q LEFT JOIN users u ON u.id=q.created_by ORDER BY q.created_at DESC")->fetchAll();
$messages = ['created' => 'Quiz created successfully.', 'updated' => 'Quiz status updated.', 'deleted' => 'Quiz deleted.', 'invalid' => 'Please enter a quiz title.', 'error' => 'Could not complete the action.'];
$status = (string)($_GET['status'] ?? '');
$pageTitle = 'Quizzes';
$activePage = 'quizzes';
require __DIR__ . '/_layout_top.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">ASSESSMENT LIBRARY</div>
        <h1>Quiz <em>management</em></h1>
        <p>Create and organise quizzes for your students.</p>
    </div>
    <button class="button button-primary" type="button" id="openCreateQuizModal">＋ Create quiz</button>
</section>

<?php if (isset($messages[$status])): ?>
<?php $isOk = in_array($status, ['created', 'updated', 'deleted', 'imported', 'saved'], true); ?>
<div class="notice <?= $isOk ? 'success' : 'error' ?>" <?= $isOk ? '' : 'role="alert"' ?>>
    <?= h($messages[$status]) ?>
</div>
<?php endif; ?>


<section class="content-card">
    <div class="section-head">
        <div>
            <div class="eyebrow">ALL ASSESSMENTS</div>
            <h2>Quiz library <span class="count-pill"><?= count($quizzes) ?></span></h2>
        </div>
        <span class="soft-tag">1 question = 1 point</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Quiz</th>
                    <th>Duration</th>
                    <th>Questions</th>
                    <th>Attempts</th>
                    <th>Status</th>
                    <th>Created by</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$quizzes): ?>
                <tr>
                    <td colspan="7" class="empty-state">No quizzes created yet. Click “Create quiz” above to add your
                        first quiz.</td>
                </tr>
                <?php endif; ?>
                <?php foreach ($quizzes as $q): ?>
                <tr>
                    <td>
                        <b><?= h($q['title']) ?></b>
                        <?php if ($q['description']): ?>
                        <small class="table-sub"><?= h($q['description']) ?></small>
                        <?php endif; ?>
                    </td>
                    <td><?= (int)$q['duration_minutes'] ?> min</td>
                    <td><?= (int)$q['question_count'] ?></td>
                    <td><?= (int)$q['attempts'] ?></td>
                    <td><span class="role-badge <?= h($q['status']) ?>"><?= h(ucfirst($q['status'])) ?></span></td>
                    <td><?= h($q['creator'] ?? '—') ?></td>
                    <td>
                        <div class="action-row action-pills">
                            <a class="action-pill pill-questions" href="questions.php?quiz_id=<?= (int)$q['id'] ?>">
                                Questions
                            </a>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="status">
                                <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                                <button
                                    class="action-pill <?= $q['status'] === 'published' ? 'pill-unpublish' : 'pill-publish' ?>"
                                    type="submit">
                                    <?= $q['status'] === 'published' ? 'Unpublish' : 'Publish' ?>
                                </button>
                            </form>
                            <form method="post" onsubmit="return confirm('Delete this quiz and its linked results?')">
                                <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="quiz_id" value="<?= (int)$q['id'] ?>">
                                <button class="action-pill pill-delete" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- CREATE QUIZ MODAL -->
<div class="admin-modal-backdrop" id="createQuizModal" role="dialog" aria-modal="true" aria-labelledby="createQuizTitle"
    hidden>
    <div class="admin-modal-card admin-modal-wide">
        <button type="button" class="modal-close" data-close="createQuizModal" aria-label="Close">×</button>
        <div class="eyebrow">NEW ASSESSMENT</div>
        <h2 id="createQuizTitle">Create a quiz</h2>
        <p class="modal-desc">1 question = 1 point. Questions can be added after creating the quiz.</p>

        <form method="post" class="admin-form form-grid">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="create">
            <label class="span-2">Quiz title
                <input name="title" maxlength="160" placeholder="e.g. Computer Fundamentals — Test 1" required>
            </label>
            <label class="span-2">Description
                <textarea name="description" rows="3" placeholder="Briefly describe this quiz"></textarea>
            </label>
            <label>Duration (minutes)
                <input type="number" name="duration_minutes" min="1" max="300" value="30" required>
            </label>
            <label>Initial status
                <select name="status">
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                </select>
            </label>
            <div class="form-actions">
                <button class="button button-primary" type="submit">Save quiz <span>↗</span></button>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    const modal = document.getElementById('createQuizModal');
    const openBtn = document.getElementById('openCreateQuizModal');

    function openModal() {
        modal.hidden = false;
        requestAnimationFrame(() => modal.classList.add('is-open'));
    }

    function closeModal() {
        modal.classList.remove('is-open');
        setTimeout(() => {
            if (!modal.classList.contains('is-open')) modal.hidden = true;
        }, 180);
    }

    openBtn.addEventListener('click', openModal);
    modal.querySelector('[data-close]').addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
})();
</script>
<?php require __DIR__ . '/_layout_bottom.php'; ?>