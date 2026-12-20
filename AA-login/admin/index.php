<?php
require_once __DIR__ . '/_auth.php';

$pdo = db();

// Dashboard Statistics
$stats = [
    'students' => (int)$pdo->query(
        "SELECT COUNT(*) FROM users WHERE role='student'"
    )->fetchColumn(),

    'admins' => (int)$pdo->query(
        "SELECT COUNT(*) FROM users WHERE role='admin'"
    )->fetchColumn(),

    'quizzes' => (int)$pdo->query(
        "SELECT COUNT(*) FROM quizzes"
    )->fetchColumn(),

    'results' => (int)$pdo->query(
        "SELECT COUNT(*) FROM quiz_results"
    )->fetchColumn(),

    'queries' => (int)$pdo->query(
        "SELECT COUNT(*) FROM contact_queries"
    )->fetchColumn(),

    'new_queries' => (int)$pdo->query(
        "SELECT COUNT(*) FROM contact_queries
         WHERE status='unread'"
    )->fetchColumn(),
];

// Recently Registered Users
$recent = $pdo->query("
    SELECT id, full_name, email, role, created_at
    FROM users
    ORDER BY created_at DESC
    LIMIT 6
")->fetchAll();

// Latest Unread Website Queries
$unreadQueries = $pdo->query("
    SELECT *
    FROM contact_queries
    WHERE status = 'unread'
    ORDER BY id DESC
    LIMIT 5
")->fetchAll();

$pageTitle = 'Overview';
$activePage = 'overview';

require __DIR__ . '/_layout_top.php';
?>

<!-- WELCOME SECTION -->
<section class="welcome-row">
    <div>
        <div class="eyebrow">ACADEMY CONTROL CENTRE</div>
        <h1>Good to see you, <em><?= h((string)$_SESSION['user_name']) ?>.</em></h1>
        <p>Here’s what’s happening across your academy today.</p>
    </div>

    <a class="button button-primary" href="students.php#add-student">
        ＋ Add student
    </a>
</section>

<!-- DASHBOARD STATISTICS -->
<section class="stat-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
    <article class="stat-card">
        <div class="stat-top">
            <span>Total students</span>
            <span class="stat-icon">♙</span>
        </div>
        <strong><?= $stats['students'] ?></strong>
        <small>Registered learners</small>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span>Quizzes</span>
            <span class="stat-icon gold">▤</span>
        </div>
        <strong><?= $stats['quizzes'] ?></strong>
        <small>Created assessments</small>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span>Quiz attempts</span>
            <span class="stat-icon green">▥</span>
        </div>
        <strong><?= $stats['results'] ?></strong>
        <small>Submitted results</small>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span>Administrators</span>
            <span class="stat-icon violet">♙</span>
        </div>
        <strong><?= $stats['admins'] ?></strong>
        <small>Admin accounts</small>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span>Total queries</span>
            <span class="stat-icon">✉</span>
        </div>
        <strong><?= $stats['queries'] ?></strong>
        <small>Website enquiries</small>
        <a href="queries.php" class="text-link" style="display:inline-block;margin-top:8px;">View queries ↗</a>
    </article>

    <article class="stat-card">
        <div class="stat-top">
            <span>New queries</span>
            <span class="stat-icon gold">💬</span>
        </div>
        <strong><?= $stats['new_queries'] ?></strong>
        <small>Unread enquiries</small>
        <a href="queries.php?status=unread" class="text-link" style="display:inline-block;margin-top:8px;">Check new
            queries ↗</a>
    </article>
</section>

<!-- LATEST UNREAD WEBSITE QUERIES -->
<section class="content-card">
    <div class="section-head">
        <div>
            <div class="eyebrow">WEBSITE ENQUIRIES</div>
            <h2>Unread Queries <span class="count-pill"><?= count($unreadQueries) ?></span></h2>
            <p class="table-sub"><?= $stats['new_queries'] ?> total unread enquiries</p>
        </div>

        <a class="button button-primary" href="queries.php">
            View All Queries ↗
        </a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Mobile</th>
                    <th>Query</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$unreadQueries): ?>
                <tr>
                    <td colspan="6" class="empty-state">No unread queries right now.</td>
                </tr>
                <?php endif; ?>

                <?php foreach ($unreadQueries as $q): ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <span class="mini-avatar"><?= h(strtoupper(substr($q['name'], 0, 1))) ?></span>
                            <b><?= h($q['name']) ?></b>
                        </div>
                    </td>
                    <td><?= h($q['email']) ?></td>
                    <td><?= h($q['phone']) ?></td>
                    <td style="min-width:180px;max-width:300px;overflow-wrap:anywhere;">
                        <?= nl2br(h($q['query_text'])) ?>
                    </td>
                    <td><?= h(date('d M Y', strtotime($q['created_at']))) ?></td>
                    <td>
                        <span class="role-badge admin">New</span>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- RECENTLY REGISTERED USERS -->
<section class="content-card">
    <div class="section-head">
        <div>
            <div class="eyebrow">LATEST ACTIVITY</div>
            <h2>Recently registered users</h2>
        </div>

        <a class="text-link" href="students.php">View all students ↗</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$recent): ?>
                <tr>
                    <td colspan="4" class="empty-state">No accounts found yet.</td>
                </tr>
                <?php endif; ?>

                <?php foreach ($recent as $user): ?>
                <tr>
                    <td>
                        <div class="person-cell">
                            <span class="mini-avatar"><?= h(strtoupper(substr($user['full_name'], 0, 1))) ?></span>
                            <b><?= h($user['full_name']) ?></b>
                        </div>
                    </td>
                    <td><?= h($user['email']) ?></td>
                    <td>
                        <span class="role-badge <?= h($user['role']) ?>"><?= h(ucfirst($user['role'])) ?></span>
                    </td>
                    <td><?= h(date('d M Y', strtotime($user['created_at']))) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- QUICK ACTIONS -->
<section class="quick-grid" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
    <a class="quick-card" href="students.php#add-student">
        <span>＋</span>
        <div>
            <b>Register a student</b>
            <small>Create a learner account.</small>
        </div>
        <i>↗</i>
    </a>

    <a class="quick-card" href="quizzes.php#add-quiz">
        <span>▤</span>
        <div>
            <b>Create a quiz</b>
            <small>Add an assessment.</small>
        </div>
        <i>↗</i>
    </a>

    <a class="quick-card" href="queries.php">
        <span>💬</span>
        <div>
            <b>Website Queries</b>
            <small><?= $stats['new_queries'] ?> unread enquiries</small>
        </div>
        <i>↗</i>
    </a>
</section>

<?php require __DIR__ . '/_layout_bottom.php'; ?>