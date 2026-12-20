<?php
require_once __DIR__ . '/_auth.php';
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'create') {
            $name = trim((string)($_POST['full_name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $password = (string)($_POST['password'] ?? '');
            $role = (string)($_POST['role'] ?? 'student');
            if ($name === '' || mb_strlen($name) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 4 || !in_array($role, ['student', 'admin'], true)) {
                redirect_admin('students.php', 'invalid');
            }
            $stmt = $pdo->prepare('INSERT INTO users (full_name,email,password_hash,role) VALUES (?,?,?,?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
            redirect_admin('students.php', 'created');
        }
        if ($action === 'role') {
            $id = (int)($_POST['user_id'] ?? 0);
            $role = (string)($_POST['role'] ?? '');
            if ($id === (int)$_SESSION['user_id']) redirect_admin('students.php', 'selfrole');
            if (!in_array($role, ['student', 'admin'], true)) redirect_admin('students.php', 'invalid');
            $stmt = $pdo->prepare('UPDATE users SET role=? WHERE id=?');
            $stmt->execute([$role, $id]);
            redirect_admin('students.php', 'updated');
        }
        if ($action === 'status') {
            $id = (int)($_POST['user_id'] ?? 0);
            if ($id === (int)$_SESSION['user_id']) redirect_admin('students.php', 'selfstatus');
            $stmt = $pdo->prepare('UPDATE users SET is_active = IF(is_active=1,0,1) WHERE id=?');
            $stmt->execute([$id]);
            redirect_admin('students.php', 'status');
        }
        if ($action === 'delete') {
            $id = (int)($_POST['user_id'] ?? 0);
            if ($id === (int)$_SESSION['user_id']) redirect_admin('students.php', 'selfdelete');
            $stmt = $pdo->prepare('DELETE FROM users WHERE id=?');
            $stmt->execute([$id]);
            redirect_admin('students.php', 'deleted');
        }
    } catch (PDOException $e) {
        error_log($e->getMessage());
        redirect_admin('students.php', $e->getCode() === '23000' ? 'duplicate' : 'error');
    }
}
$q = trim((string)($_GET['q'] ?? ''));
$sql = "SELECT id,full_name,email,role,is_active,created_at FROM users";
$params = [];
if ($q !== '') {
    $sql .= " WHERE full_name LIKE ? OR email LIKE ?";
    $params = ['%' . $q . '%', '%' . $q . '%'];
}
$sql .= " ORDER BY created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$students = $stmt->fetchAll();
$messages = ['created' => 'Student account created successfully.', 'updated' => 'User role updated.', 'status' => 'Account status changed.', 'deleted' => 'User deleted.', 'duplicate' => 'This email address is already registered.', 'invalid' => 'Please check the details. Password must be at least 10 characters.', 'selfrole' => 'You cannot change your own administrator role.', 'selfstatus' => 'You cannot deactivate your own account.', 'selfdelete' => 'You cannot delete your own account.', 'error' => 'Something went wrong. Please try again.'];
$status = (string)($_GET['status'] ?? '');
$pageTitle = 'Students';
$activePage = 'students';
require __DIR__ . '/_layout_top.php';
?>
<section class="page-heading">
    <div>
        <div class="eyebrow">PEOPLE & ACCESS</div>
        <h1>Student <em>management</em></h1>
        <p>Register learners, manage access and assign account roles.</p>
    </div><a class="button button-primary" href="#add-student">＋ Register student</a>
</section>
<?php if (isset($messages[$status])): ?><div class="notice <?= in_array($status, ['created', 'updated', 'status', 'deleted'], true) ? 'success' : 'error' ?>"><?= h($messages[$status]) ?></div><?php endif; ?>
<section class="content-card" id="add-student">
    <div class="section-head">
        <div>
            <div class="eyebrow">NEW ACCOUNT</div>
            <h2>Register a user</h2>
        </div><span class="soft-tag">Password min. 10 characters</span>
    </div>
    <form method="post" class="admin-form form-grid">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="create">
        <label>Full name<input name="full_name" placeholder="Enter student full name" required></label>
        <label>Email address<input type="email" name="email" placeholder="student@example.com" required></label>
        <label>Password<input type="password" name="password" placeholder="Create a strong password" required></label>
        <label>Account role<select name="role">
                <option value="student">Student</option>
                <option value="admin">Administrator</option>
            </select></label>
        <div class="form-actions"><button class="button button-primary" type="submit">Create account <span>↗</span></button></div>
    </form>
</section>
<section class="content-card">
    <div class="section-head">
        <div>
            <div class="eyebrow">ACADEMY DIRECTORY</div>
            <h2>All users <span class="count-pill"><?= count($students) ?></span></h2>
        </div>
        <form class="search-form" method="get"><input name="q" value="<?= h($q) ?>" placeholder="Search name or email"><button class="button button-light">Search</button><?php if ($q !== ''): ?><a class="clear-link" href="students.php">Clear</a><?php endif; ?></form>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>User</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Manage role</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$students): ?><tr>
                        <td colspan="6" class="empty-state">No users match your search.</td>
                    </tr><?php endif; ?>
                <?php foreach ($students as $u): ?><tr>
                        <td>
                            <div class="person-cell"><span class="mini-avatar"><?= h(strtoupper(substr($u['full_name'], 0, 1))) ?></span>
                                <div><b><?= h($u['full_name']) ?></b><small><?= h($u['email']) ?></small></div>
                            </div>
                        </td>
                        <td><span class="role-badge <?= h($u['role']) ?>"><?= h(ucfirst($u['role'])) ?></span></td>
                        <td><span class="status-dot <?= (int)$u['is_active'] === 1 ? 'is-active' : 'is-inactive' ?>"><?= (int)$u['is_active'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td><?= h(date('d M Y', strtotime($u['created_at']))) ?></td>
                        <td><?php if ((int)$u['id'] === (int)$_SESSION['user_id']): ?><span class="muted">Your account</span><?php else: ?><form method="post" class="inline-form"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="role"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><select name="role" aria-label="Change role for <?= h($u['full_name']) ?>" onchange="this.form.submit()">
                                        <option value="student" <?= $u['role'] === 'student' ? 'selected' : '' ?>>Student</option>
                                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                    </select></form><?php endif; ?></td>
                        <td>
                            <div class="action-row">
                                <form method="post"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="table-action" type="submit"><?= (int)$u['is_active'] === 1 ? 'Deactivate' : 'Activate' ?></button></form><?php if ((int)$u['id'] !== (int)$_SESSION['user_id']): ?><form method="post" onsubmit="return confirm('Delete this account permanently?')"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>"><button class="table-action danger" type="submit">Delete</button></form><?php endif; ?>
                            </div>
                        </td>
                    </tr><?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/_layout_bottom.php'; ?>