# AADARSH ACADEMY — PHP + MySQL Login

## Stack
HTML5, CSS3, JavaScript, PHP 8+ and MySQL. Responsive student login with a matching navy, ivory and gold visual style.

## Files
- `login.php` — login form and authentication
- `config.php` — PDO database connection
- `database.sql` — database and users table
- `create_user.php` — CLI-only account creation helper
- `dashboard.php` — protected page after login
- `logout.php` — destroys the session
- `assets/css/style.css` and `assets/js/app.js`

## XAMPP setup
1. Copy this folder into `C:\xampp\htdocs\`.
2. Start Apache and MySQL.
3. Open `http://localhost/phpmyadmin` and import `database.sql`.
4. Check database username/password in `config.php` (default XAMPP is often root with blank password).
5. Open a terminal in this project folder and create a test account:

   `php create_user.php "Academy Student" "student@example.com" "StrongPassword123!"`

6. Visit `http://localhost/aadarsh-academy-login/login.php`.

## Security included
- `password_hash()` and `password_verify()`
- PDO prepared statements
- CSRF token
- Session ID regeneration after successful login
- Generic invalid-login message
- Output escaping
- CLI-only user creation script

For production, use HTTPS, configure secure PHP session cookies, add login rate limiting, password reset and role-based authorization. Update the database credentials before deployment.
