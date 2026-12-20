# AADARSH ACADEMY Admin Panel

This adds a protected PHP/MySQL admin panel to the existing AADARSH Academy login project.

## Included
- Responsive sidebar: Overview, Students, Quizzes, Quiz Results
- Register a user with a password hash and student/admin role
- Change a user's role, activate/deactivate accounts, and delete accounts
- Create quizzes, set duration/marks, publish/unpublish and delete
- Results table with score and percentage
- Admin-only page protection, PDO prepared statements, CSRF checks and output escaping

## Install
1. Copy the `admin` folder into your existing `aadarsh-academy-login` project.
2. Replace the project's `create_user.php` with the included updated file (optional, but recommended).
3. Import `database_admin.sql` in phpMyAdmin. Do not re-import the original `database.sql` if your users table already exists.
4. Replace `login.php` with the updated version supplied in this package.
5. Replace `dashboard.php` with the updated version supplied in this package.
6. Ensure `config.php` still points to your `aadarsh_academy` database.
7. Sign in with an account whose role is `admin`.

## Create the first admin
From PowerShell, inside the project folder:
`C:\\xampp\\php\\php.exe create_user.php "Academy Admin" "admin@example.com" "StrongPassword123!" admin`

If PHP is already on PATH:
`php create_user.php "Academy Admin" "admin@example.com" "StrongPassword123!" admin`

Then open `http://localhost/aadarsh-academy-login/login.php`. After admin sign-in, the login redirects to `/admin/index.php`.

## Important
- The Results page displays submitted rows in `quiz_results`. This admin module creates quiz records, but student-facing quiz-taking and result submission workflow is a separate next development phase.
- Do not delete the only active admin account. The panel prevents an admin from changing, deactivating, or deleting their own account.
- For a live deployment, enable HTTPS, secure session cookies, rate limiting and regular database backups.
