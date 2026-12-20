<?php
require_once __DIR__ . '/includes/auth.php';
require_guest();

$title = 'Register';
$errors = [];
$old = ['username' => '', 'email' => '', 'gender' => '', 'dob' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'username' => trim($_POST['username'] ?? ''),
        'email' => trim($_POST['email'] ?? ''),
        'gender' => $_POST['gender'] ?? '',
        'dob' => trim($_POST['dob'] ?? ''),
    ];
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    $errors = validate_account_fields($old);
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters.';
    }
    if ($confirm !== $password) {
        $errors['confirm_password'] = 'Passwords do not match.';
    }

    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $email = strtolower($old['email']);
        $stmt = $conn->prepare("INSERT INTO Users (username, email, password, gender, dateOfBirth, role) VALUES (?, ?, ?, ?, ?, 'member')");
        $stmt->bind_param('sssss', $old['username'], $email, $hash, $old['gender'], $old['dob']);
        $stmt->execute();

        $newUser = ['id' => $conn->insert_id, 'username' => $old['username'], 'email' => $email, 'role' => 'member'];
        login_user($newUser, false);
        set_flash('Account created. Welcome to CineRent, ' . $old['username'] . '!');
        redirect('catalog.php');
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="auth-card" style="max-width:520px">
    <div class="brand">CineRent</div>
    <h2>Create Account</h2>
    <div class="sub">Join CineRent and start renting today</div>

    <form method="post" action="register.php" novalidate>
        <div class="form-group<?= has_error($errors, 'username') ?>">
            <label for="username">Username</label>
            <input type="text" id="username" name="username" placeholder="4–20 characters" value="<?= e($old['username']) ?>">
            <?= field_error($errors, 'username') ?>
        </div>
        <div class="form-group<?= has_error($errors, 'email') ?>">
            <label for="email">Email</label>
            <input type="text" id="email" name="email" placeholder="example@gmail.com" value="<?= e($old['email']) ?>">
            <?= field_error($errors, 'email') ?>
        </div>
        <div class="form-row-2">
            <div class="form-group<?= has_error($errors, 'password') ?>">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Min. 8 characters">
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="form-group<?= has_error($errors, 'confirm_password') ?>">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat password">
                <?= field_error($errors, 'confirm_password') ?>
            </div>
        </div>
        <div class="form-row-2">
            <div class="form-group<?= has_error($errors, 'gender') ?>">
                <label for="gender">Gender</label>
                <select id="gender" name="gender">
                    <option value="">-- Select --</option>
                    <option value="Male"<?= $old['gender'] === 'Male' ? ' selected' : '' ?>>Male</option>
                    <option value="Female"<?= $old['gender'] === 'Female' ? ' selected' : '' ?>>Female</option>
                </select>
                <?= field_error($errors, 'gender') ?>
            </div>
            <div class="form-group<?= has_error($errors, 'dob') ?>">
                <label for="dob">Date of Birth</label>
                <input type="date" id="dob" name="dob" value="<?= e($old['dob']) ?>">
                <?= field_error($errors, 'dob') ?>
            </div>
        </div>
        <button class="btn-red btn-block" type="submit">Create Account</button>
    </form>

    <div class="switch">Already have an account? <a href="login.php">Sign in</a></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
