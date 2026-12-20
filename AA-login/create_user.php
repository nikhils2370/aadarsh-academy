<?php

declare(strict_types=1);
/* CLI only. Usage: php create_user.php "Admin Name" "admin@example.com" "StrongPassword123!" admin */
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit('Not found');
}
require_once __DIR__ . '/config.php';
if ($argc < 4 || $argc > 5) {
  fwrite(STDERR, "Usage: php create_user.php \"Full Name\" \"email\" \"password\" [student|admin]\n");
  exit(1);
}
$name = trim($argv[1]);
$email = strtolower(trim($argv[2]));
$password = $argv[3];
$role = $argv[4] ?? 'student';
if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 4 || !in_array($role, ['student', 'admin'], true)) {
  fwrite(STDERR, "Enter a name, valid email, password of at least 10 characters and role student/admin.\n");
  exit(1);
}
try {
  $stmt = db()->prepare('INSERT INTO users(full_name,email,password_hash,role) VALUES(?,?,?,?)');
  $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
  fwrite(STDOUT, ucfirst($role) . " account created successfully.\n");
} catch (PDOException $e) {
  fwrite(STDERR, "Could not create account. Email may already exist or database is unavailable.\n");
  exit(1);
}
