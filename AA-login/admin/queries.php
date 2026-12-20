<?php
require_once __DIR__ . '/_auth.php';

$pdo = db();

function queryGo($msg)
{
    header('Location: queries.php?msg=' . urlencode($msg));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    csrf_check();

    $id = (int)($_POST['id'] ?? 0);
    $action = $_POST['action'] ?? '';

    try {

        if ($action === 'read') {

            $stmt = $pdo->prepare(
                "UPDATE contact_queries
                 SET status = 'read'
                 WHERE id = ?"
            );

            $stmt->execute([$id]);

            queryGo('updated');
        }

        if ($action === 'unread') {

            $stmt = $pdo->prepare(
                "UPDATE contact_queries
                 SET status = 'unread'
                 WHERE id = ?"
            );

            $stmt->execute([$id]);

            queryGo('updated');
        }

        if ($action === 'delete') {

            $stmt = $pdo->prepare(
                "DELETE FROM contact_queries
                 WHERE id = ?"
            );

            $stmt->execute([$id]);

            queryGo('deleted');
        }
    } catch (Throwable $e) {

        error_log($e->getMessage());

        queryGo('error');
    }
}

$stmt = $pdo->query(
    "SELECT * FROM contact_queries
     ORDER BY id DESC"
);

$queries = $stmt->fetchAll();

$unread = (int)$pdo->query(
    "SELECT COUNT(*) FROM contact_queries
     WHERE status = 'unread'"
)->fetchColumn();

$pageTitle = 'Contact Queries';
$activePage = 'queries';

require __DIR__ . '/_layout_top.php';
?>

<section class="page-heading">

    <div>

        <div class="eyebrow">
            ADMIN PANEL
        </div>

        <h1>Website <em>Queries</em></h1>

        <p>
            Total Queries: <?= count($queries) ?>
            · Unread: <?= $unread ?>
        </p>

    </div>

</section>

<?php if (($_GET['msg'] ?? '') === 'updated'): ?>

<div class="notice success">
    Query status updated.
</div>

<?php elseif (($_GET['msg'] ?? '') === 'deleted'): ?>

<div class="notice success">
    Query deleted successfully.
</div>

<?php elseif (($_GET['msg'] ?? '') === 'error'): ?>

<div class="notice error">
    Something went wrong.
</div>

<?php endif; ?>

<section class="content-card">

    <h2>All Queries</h2>

    <?php if (!$queries): ?>

    <p class="empty-state">
        No queries received yet.
    </p>

    <?php endif; ?>

    <?php foreach ($queries as $q): ?>

    <article class="question-item">

        <div style="flex:1; min-width:0;">

            <h3>
                <?= h($q['name']) ?>
            </h3>

            <p>
                <b>Email:</b>
                <?= h($q['email']) ?>
            </p>

            <p>
                <b>Mobile:</b>
                <?= h($q['phone']) ?>
            </p>

            <p style="overflow-wrap:anywhere;">

                <b>Query:</b><br>

                <?= nl2br(h($q['query_text'])) ?>

            </p>

            <small>
                <?= h($q['created_at']) ?>
            </small>

            <p>

                <?php if ($q['status'] === 'unread'): ?>

                <span style="
                            background:#fff3cd;
                            color:#856404;
                            padding:5px 12px;
                            border-radius:20px;
                        ">
                    New Query
                </span>

                <?php else: ?>

                <span style="
                            background:#dcfce7;
                            color:#166534;
                            padding:5px 12px;
                            border-radius:20px;
                        ">
                    Read
                </span>

                <?php endif; ?>

            </p>

        </div>

        <div class="action-row">

            <form method="POST">

                <input type="hidden" name="csrf_token" value="<?= h(
                                    $_SESSION['csrf_token']
                                ) ?>">

                <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">

                <input type="hidden" name="action" value="<?= $q['status'] === 'unread'
                                    ? 'read'
                                    : 'unread' ?>">

                <button class="table-action">

                    <?= $q['status'] === 'unread'
                            ? 'Mark as Read'
                            : 'Mark as Unread' ?>

                </button>

            </form>

            <form method="POST" onsubmit="return confirm('Delete this query?')">

                <input type="hidden" name="csrf_token" value="<?= h(
                                    $_SESSION['csrf_token']
                                ) ?>">

                <input type="hidden" name="id" value="<?= (int)$q['id'] ?>">

                <input type="hidden" name="action" value="delete">

                <button class="table-action danger">
                    Delete
                </button>

            </form>

        </div>
        <hr>

    </article>

    <?php endforeach; ?>

</section>

<?php require __DIR__ . '/_layout_bottom.php'; ?>