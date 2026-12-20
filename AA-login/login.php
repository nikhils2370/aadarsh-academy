<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

$error = '';
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = trim((string)($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $token = (string)($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Your session has expired. Refresh the page and try again.';
    } elseif (!filter_var($emailValue, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Please enter a valid email address and password.';
    } else {
        try {
            $stmt = db()->prepare('SELECT id, full_name, email, password_hash, role, is_active FROM users WHERE email = :email LIMIT 1');
            $stmt->execute(['email' => $emailValue]);
            $user = $stmt->fetch();

            if ($user && (int)$user['is_active'] === 1 && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . ($user['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php'));
                exit;
            }
            $error = 'Incorrect email or password. Please try again.';
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $error = 'We could not sign you in right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0D1B2A">
    <title>Student Login | AADARSH ACADEMY</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/png" sizes="32x32" href="../images/Aadarsh Academy Circular Emblem.png">
    <link rel="apple-touch-icon" href="../images/Aadarsh Academy Circular Emblem.png">
    <script src="assets/js/app.js" defer></script>
</head>

<body>
    <main class="login-shell">
        <section class="visual-panel">
            <a class="brand" href="../index.html"><img src="../images/Aadarsh Academy Circular Emblem.png" alt=""
                    class="brand-mark"><span class="brand-copy"><strong>AADARSH
                        ACADEMY</strong><small>LEARN · GROW · ACHIEVE</small></span></a>
            <div class="visual-content">
                <span class="eyebrow"><i></i> YOUR LEARNING JOURNEY</span>
                <h1>Every great<br>future begins<br><em>with a step.</em></h1>
                <p>A place to learn with purpose, build confidence and move closer to the future you imagine.</p>
            </div>
            <div class="visual-footer"><span class="footer-line"></span><span>KNOWLEDGE OPENS DOORS.</span><span
                    class="footer-location">UDAIPUR, RAJASTHAN</span></div>
        </section>

        <section class="form-panel">
            <div class="form-topline"><span class="mobile-brand">AADARSH <b>ACADEMY</b></span><span
                    class="secure-note">⌑ &nbsp;SECURE STUDENT PORTAL</span></div>
            <div class="form-wrap">
                <div class="welcome-label">WELCOME BACK</div>
                <h2>Sign in to your<br><em>account.</em></h2>
                <p class="form-intro">Enter your details below to continue your learning journey.</p>

                <?php if ($error !== ''): ?>
                <div class="alert" role="alert">! &nbsp;<?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <form id="loginForm" method="POST" action="login.php" novalidate>
                    <input type="hidden" name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="field">
                        <label for="email">Email address</label>
                        <div class="input-wrap"><span class="field-icon">✉</span>
                            <input id="email" name="email" type="email" autocomplete="username"
                                placeholder="you@example.com" maxlength="190" required
                                value="<?= htmlspecialchars($emailValue, ENT_QUOTES, 'UTF-8') ?>">
                        </div><small class="field-error" id="emailError"></small>
                    </div>
                    <div class="field">
                        <label for="password">Password</label>
                        <div class="input-wrap"><span class="field-icon">▣</span>
                            <input id="password" name="password" type="password" autocomplete="current-password"
                                placeholder="Enter your password" required>
                            <button class="toggle-password" type="button" id="togglePassword" aria-label="Show password"
                                aria-pressed="false">◉</button>
                        </div><small class="field-error" id="passwordError"></small>
                    </div>
                    <button class="submit-btn" type="submit"><span>Sign in to portal</span><span
                            class="arrow">↗</span></button>
                </form>
                <div class="form-bottom"><span class="bottom-rule"></span>
                    <p>Need help accessing your account?</p><a href="mailto:info@aadarshacademy.in">Contact the academy
                        ↗</a>
                </div>
            </div>
            <footer class="form-footer"><span>© <?= date('Y') ?> AADARSH ACADEMY</span><span>LEARN WITH PURPOSE.</span>
            </footer>
        </section>
    </main>
</body>

</html>