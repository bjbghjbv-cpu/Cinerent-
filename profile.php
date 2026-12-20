<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
$title = 'My Profile';

$me = current_user();
$uid = (int) $me['id'];
$errors = [];

$stmt = $conn->prepare('SELECT * FROM Users WHERE id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$action = $_POST['action'] ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'info') {
    $in = [
        'username' => trim($_POST['username'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'gender' => $_POST['gender'] ?? '',
        'dob' => trim($_POST['dob'] ?? ''),
    ];
    $errors = validate_account_fields($in, $uid);
    if (!$errors) {
        $email = strtolower($in['email']);
        $stmt = $conn->prepare('UPDATE Users SET username = ?, email = ?, gender = ?, dateOfBirth = ? WHERE id = ?');
        $stmt->bind_param('ssssi', $in['username'], $email, $in['gender'], $in['dob'], $uid);
        $stmt->execute();
        $_SESSION['user']['username'] = $in['username'];
        $_SESSION['user']['email'] = $email;
        set_flash('Profile updated.');
        redirect('profile.php');
    }
    $user = array_merge($user, ['username' => $in['username'], 'email' => $in['email'], 'gender' => $in['gender'], 'dateOfBirth' => $in['dob']]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'password') {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if (!password_verify($current, $user['password'])) {
        $errors['current_password'] = 'Current password is incorrect.';
    }
    if (strlen($new) < 8) {
        $errors['new_password'] = 'New password must be at least 8 characters.';
    }
    if ($confirm !== $new) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }
    if (!$errors) {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE Users SET password = ? WHERE id = ?');
        $stmt->bind_param('si', $hash, $uid);
        $stmt->execute();
        set_flash('Password updated.');
        redirect('profile.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
    if (!password_verify($_POST['del_password'] ?? '', $user['password'])) {
        $errors['del_password'] = 'Password is incorrect. Account not deleted.';
    } else {
        $stmt = $conn->prepare('DELETE FROM Users WHERE id = ?');
        $stmt->bind_param('i', $uid);
        $stmt->execute();
        logout_user();
        header('Location: index.php');
        exit;
    }
}

$stmt = $conn->prepare('SELECT createdAt FROM Users WHERE id = ?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$createdAt = $stmt->get_result()->fetch_assoc()['createdAt'];

require __DIR__ . '/includes/header.php';
?>
<div class="profile-wrap">
    <div class="page-head" style="display:block">
        <div class="page-title">&#128100; My Profile</div>
        <div class="page-sub">Manage your account information</div>
    </div>

    <?php if ($errors && $action === 'info'): ?><div class="alert alert-error"><span>Please fix the errors below.</span></div><?php endif; ?>

    <section class="card section-card">
        <h2>&#9998; Update Profile Info</h2>
        <form method="post" action="profile.php" novalidate>
            <input type="hidden" name="action" value="info">
            <div class="form-row-2">
                <div class="form-group<?= has_error($errors, 'username') ?>">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" value="<?= e($user['username']) ?>">
                    <?= field_error($errors, 'username') ?>
                </div>
                <div class="form-group<?= has_error($errors, 'email') ?>">
                    <label for="email">Email</label>
                    <input type="text" id="email" name="email" value="<?= e($user['email']) ?>">
                    <?= field_error($errors, 'email') ?>
                </div>
                <div class="form-group<?= has_error($errors, 'gender') ?>">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender">
                        <option value="Male"<?= $user['gender'] === 'Male' ? ' selected' : '' ?>>Male</option>
                        <option value="Female"<?= $user['gender'] === 'Female' ? ' selected' : '' ?>>Female</option>
                    </select>
                    <?= field_error($errors, 'gender') ?>
                </div>
                <div class="form-group<?= has_error($errors, 'dob') ?>">
                    <label for="dob">Date of Birth</label>
                    <input type="date" id="dob" name="dob" value="<?= e($user['dateOfBirth']) ?>">
                    <?= field_error($errors, 'dob') ?>
                </div>
            </div>
            <button class="btn-red" type="submit">Save Changes</button>
        </form>
    </section>

    <section class="card section-card">
        <h2>&#128274; Change Password</h2>
        <form method="post" action="profile.php" novalidate>
            <input type="hidden" name="action" value="password">
            <div class="form-group<?= has_error($errors, 'current_password') ?>">
                <label for="current_password">Current Password</label>
                <input type="password" id="current_password" name="current_password">
                <?= field_error($errors, 'current_password') ?>
            </div>
            <div class="form-row-2">
                <div class="form-group<?= has_error($errors, 'new_password') ?>">
                    <label for="new_password">New Password</label>
                    <input type="password" id="new_password" name="new_password" placeholder="Min. 8 characters">
                    <?= field_error($errors, 'new_password') ?>
                </div>
                <div class="form-group<?= has_error($errors, 'confirm_password') ?>">
                    <label for="confirm_password">Confirm New Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat new password">
                    <?= field_error($errors, 'confirm_password') ?>
                </div>
            </div>
            <button class="btn-red" type="submit">Update Password</button>
        </form>
    </section>

    <section class="card section-card">
        <h2>&#128203; Account Details</h2>
        <div class="meta-row">
            <div><span class="k">Role:</span><span class="pill <?= $user['role'] === 'admin' ? 'pill-admin' : 'pill-member' ?>"><?= e(ucfirst($user['role'])) ?></span></div>
            <div><span class="k">Member since:</span><b><?= date('d M Y', strtotime($createdAt)) ?></b></div>
        </div>
    </section>

    <section class="card section-card delete-card">
        <h2 style="color:#ff7a7a">&#128465; Delete Account</h2>
        <p class="muted" style="margin-bottom:14px">This permanently deletes your account and rental history. Enter your password to confirm.</p>
        <form method="post" action="profile.php" novalidate data-confirm="Delete your account permanently? This cannot be undone.">
            <input type="hidden" name="action" value="delete">
            <div class="form-group<?= has_error($errors, 'del_password') ?>">
                <label for="del_password">Confirm Password</label>
                <input type="password" id="del_password" name="del_password" style="max-width:360px">
                <?= field_error($errors, 'del_password') ?>
            </div>
            <button class="btn-danger" type="submit">Delete My Account</button>
        </form>
    </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
