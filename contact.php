<?php
session_start();

require_once __DIR__ . '/AA-login/config.php';

$pdo = db();

$success = '';
$error = '';

if (empty($_SESSION['contact_csrf'])) {
    $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $query = trim($_POST['query'] ?? '');

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['contact_csrf'], $token)) {
        $error = 'Invalid request. Please refresh the page.';
    } elseif ($name === '' || $email === '' || $phone === '' || $query === '') {
        $error = 'Please fill all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email.';
    } elseif (!preg_match('/^[0-9]{10}$/', $phone)) {
        $error = 'Please enter a valid 10-digit number.';
    } elseif (mb_strlen($name) > 150 || strlen($email) > 190 || mb_strlen($query) > 5000) {
        $error = 'Entered details are too long.';
    } else {
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO contact_queries (name, email, phone, query_text) VALUES (?, ?, ?, ?)"
            );
            $stmt->execute([$name, $email, $phone, $query]);

            $_SESSION['contact_csrf'] = bin2hex(random_bytes(32));
            $_SESSION['contact_success'] = 'Your query submitted successfully!';

            header('Location: contact.php');
            exit;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Something went wrong. Please try again.';
        }
    }
}

$success = $_SESSION['contact_success'] ?? '';
unset($_SESSION['contact_success']);

function contactEscape($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0D1B2A">
    <title>Contact Us | AADARSH ACADEMY</title>
    <link rel="stylesheet" href="contact.css">
</head>

<body>

    <header class="page-top">
        <a class="brand-link" href="index.html">
            <div class="logo-dev"><img src="images/Aadarsh Academy Circular Emblem.png" alt="AA-logo" class="logo-img">
            </div>
            <b>AADARSH <span>ACADEMY</span></b>
        </a>
        <nav class="top-nav">
            <a href="index.html">Home</a>
            <a href="#contact">Location</a>
            <a href="AA-login/login.php" class="nav-pill">Student Login</a>
        </nav>
    </header>

    <main>
        <section class="contact-section">
            <div class="contact-container">

                <div class="contact-hero-card">
                    <span class="contact-tag">AADARSH ACADEMY</span>
                    <h1>Get in <em>Touch</em></h1>
                    <p>
                        Have questions about our courses, admissions or examinations?
                        Send us your query and our team will get back to you.
                    </p>

                    <div class="contact-feature"><span>✓</span> Course Information</div>
                    <div class="contact-feature"><span>✓</span> Admission Enquiry</div>
                    <div class="contact-feature"><span>✓</span> Student Support</div>
                </div>

                <div class="contact-card">
                    <h2>Send Your Query</h2>

                    <?php if ($success): ?>
                    <div class="alert success" role="status">
                        <?= contactEscape($success) ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                    <div class="alert error" role="alert">
                        <?= contactEscape($error) ?>
                    </div>
                    <?php endif; ?>

                    <form method="POST" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= contactEscape($_SESSION['contact_csrf']) ?>">

                        <div class="form-group">
                            <label for="name">Full Name</label>
                            <input type="text" id="name" name="name" maxlength="150" placeholder="Enter your full name"
                                value="<?= contactEscape($_POST['name'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="email">Email Address</label>
                            <input type="email" id="email" name="email" maxlength="190" placeholder="Enter your email"
                                value="<?= contactEscape($_POST['email'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="phone">Mobile Number</label>
                            <input type="tel" id="phone" name="phone" pattern="[0-9]{10}" maxlength="10"
                                placeholder="Enter 10-digit mobile number"
                                value="<?= contactEscape($_POST['phone'] ?? '') ?>" required>
                        </div>

                        <div class="form-group">
                            <label for="query">Your Query</label>
                            <textarea id="query" name="query" rows="5" maxlength="5000"
                                placeholder="Write your query here..."
                                required><?= contactEscape($_POST['query'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="submit-btn">
                            Submit Query ↗
                        </button>
                    </form>
                </div>

            </div>
        </section>

        <section id="contact" class="location-section">
            <div class="container">
                <div class="section-head">
                    <span class="eyebrow">Visit Us</span>
                    <h2>Get in Touch With <em>AADARSH ACADEMY</em></h2>
                    <p>Visit us in Jaisalmer to ask about courses, admissions and class timings.</p>
                </div>

                <div class="contact-grid">
                    <div class="info-panel">
                        <h3>Academy Information</h3>

                        <div class="contact-item">
                            <span>📍</span>
                            <div>
                                <b>Address</b>
                                Gulastala Rd, near Bikaner Sweet Home, Sutharpara, Mohta Para, Jaisalmer, Rajasthan
                                345001
                            </div>
                        </div>

                        <div class="contact-item">
                            <span>⭐</span>
                            <div>
                                <b>Google Rating</b>
                                4.7 stars · 139 reviews
                            </div>
                        </div>

                        <div class="contact-item">
                            <span>🎓</span>
                            <div>
                                <b>Category</b>
                                Computer Training School
                            </div>
                        </div>

                        <a class="btn" target="_blank" rel="noopener" href="https://maps.app.goo.gl/kzgg9wdw1ezQFC6k8">
                            Open in Google Maps ↗
                        </a>
                    </div>

                    <iframe class="map" title="AADARSH ACADEMY location map" loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        src="https://www.google.com/maps?q=AADARSH%20ACADEMY%2C%20Gulastala%20Road%2C%20Jaisalmer%2C%20Rajasthan%20345001&output=embed"></iframe>
                </div>
            </div>
        </section>
    </main>

</body>

</html>