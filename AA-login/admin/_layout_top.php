<?php
$pageTitle = $pageTitle ?? 'Overview';
$activePage = $activePage ?? 'overview';
$initial = strtoupper(substr((string)($_SESSION['user_name'] ?? 'A'), 0, 1));
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#0D1B2A">
    <title><?= h($pageTitle) ?> | AADARSH ACADEMY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/admin.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../../images/Aadarsh Academy Circular Emblem.png">
    <link rel="apple-touch-icon" href="../../images/Aadarsh Academy Circular Emblem.png">
    <script src="assets/admin.js" defer></script>
</head>

<body class="admin-body">
    <div class="admin-shell">
        <aside class="sidebar" id="sidebar">
            <a class="side-brand" href="index.php"><img src="../../images/Aadarsh Academy Circular Emblem.png" alt=""
                    class="brand-mark"><span><b>AADARSH</b><small>ACADEMY
                        ADMIN</small></span></a>
            <div class="side-caption">WORKSPACE</div>
            <nav class="side-nav">
                <a class="<?= $activePage === 'overview' ? 'active' : '' ?>" href="index.php"><span
                        class="nav-icon">⌂</span>Overview</a>
                <a class="<?= $activePage === 'students' ? 'active' : '' ?>" href="students.php"><span
                        class="nav-icon">♙</span>Students</a>
                <a class="<?= $activePage === 'quizzes' ? 'active' : '' ?>" href="quizzes.php"><span
                        class="nav-icon">▤</span>Quizzes</a>
                <a class="<?= $activePage === 'results' ? 'active' : '' ?>" href="results.php"><span
                        class="nav-icon">▥</span>Quiz Results</a>
                <?php
                $sidebarUnread = (int)db()->query("
    SELECT COUNT(*)
    FROM contact_queries
    WHERE status='unread'
")->fetchColumn();
                ?>

                <a href="queries.php" class="sidebar-link <?= $activePage === 'queries' ? 'active' : '' ?>">

                    <span>💬</span>

                    Queries

                    <?php if ($sidebarUnread > 0): ?>

                    <span style="
            background:#dc2626;
            color:white;
            padding:3px 9px;
            border-radius:20px;
            font-size:11px;
            font-weight:700;
            margin-left:auto;
        ">
                        <?= $sidebarUnread ?>
                    </span>

                    <?php endif; ?>

                </a>
            </nav>
            <div class="sidebar-bottom">
                <div class="help-card"><span class="help-icon">✦</span><b>Need a hand?</b>
                    <p>Manage your academy with confidence.</p>
                </div>
                <a class="side-logout" href="../logout.php"><span>↗</span> Sign out</a>
            </div>
        </aside>
        <div class="admin-main">
            <header class="topbar">
                <button class="menu-toggle" type="button" id="menuToggle" aria-label="Open menu">☰</button>
                <div class="crumb">AADARSH ACADEMY <span>/</span> <b><?= h($pageTitle) ?></b></div>
                <div class="top-user">
                    <div class="avatar"><?= h($initial) ?></div>
                    <div><b><?= h((string)$_SESSION['user_name']) ?></b><small>Administrator</small></div>
                </div>
            </header>
            <main class="page-content">