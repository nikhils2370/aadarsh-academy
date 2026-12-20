<?php

declare(strict_types=1);
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') === 'admin') {
    header('Location: admin/index.php');
    exit;
}
function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student Portal | AADARSH ACADEMY</title>
    <link rel="stylesheet" href="assets/css/disbord.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../images/Aadarsh Academy Circular Emblem.png">
    <link rel="apple-touch-icon" href="../images/Aadarsh Academy Circular Emblem.png">
</head>

<body class="dashboard-body">
    <main class="dashboard-card">
        <div class="dashboard-brand">
            <div class="dashboard-mark"><img src="../images/Aadarsh Academy Circular Emblem.png" alt=""></div>
            <div class="welcome-label">STUDENT PORTAL</div>
        </div>

        <h1>Welcome, <em><?= e((string)$_SESSION['user_name']) ?></em></h1>
        <p class="dashboard-sub">You have successfully signed in to AADARSH ACADEMY. Ready to test your knowledge
            today?
        </p>

        <div class="dashboard-details">
            <div class="detail-item">
                <span>ACCOUNT EMAIL</span>
                <strong><?= e((string)$_SESSION['user_email']) ?></strong>
            </div>
            <div class="detail-item">
                <span>ACCOUNT ROLE</span>
                <strong class="role-badge"><?= e(strtoupper((string)$_SESSION['user_role'])) ?></strong>
            </div>
        </div>

        <div class="dashboard-actions">
            <a class="submit-btn btn-primary" href="student/quizzes.php">
                <span>Explore Quizzes</span>
                <span class="arrow">↗</span>
            </a>
            <a class="submit-btn btn-secondary" href="student/results.php">
                <span>My Results</span>
                <span class="arrow">→</span>
            </a>
            <a class="submit-btn btn-outline" href="logout.php">
                <span>Sign out</span>
                <span class="arrow">↗</span>
            </a>
        </div>
    </main>
</body>

</html>