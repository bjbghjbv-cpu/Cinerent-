<?php
require_once __DIR__ . '/includes/auth.php';
require_guest();

$title = 'Login';
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $remember = isset($_POST['remember']);

    if ($email === '') {
        $errors['email'] = 'Email is required.';
    }
    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    if (!$errors) {
        $stmt = $conn->prepare('SELECT * FROM Users WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            login_user($user, $remember);
            set_flash('Welcome back, ' . $user['username'] . '!');
            redirect('index.php');
        }
        $errors['general'] = 'Invalid email or password. Please try again.';
    }
}

require __DIR__ . '/includes/header.php';
?>
<div class="auth-card">
    <div class="brand">CineRent</div>
    <h2>Sign In</h2>
    <div class="sub">Access your CineRent account</div>

    <?php if (isset($errors['general'])): ?>
        <div class="alert alert-error"><span><?= e($errors['general']) ?></span></div>
    <?php endif; ?>

    <form method="post" action="login.php" novalidate>
        <div class="form-group<?= has_error($errors, 'email') ?>">
            <label for="email">Email</label>
            <input type="text" id="email" name="email" placeholder="your@gmail.com" value="<?= e($email) ?>">
            <?= field_error($errors, 'email') ?>
        </div>
        <div class="form-group<?= has_error($errors, 'password') ?>">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" placeholder="Password">
            <?= field_error($errors, 'password') ?>
        </div>
        <label class="checkbox"><input type="checkbox" name="remember"<?= isset($_POST['remember']) ? ' checked' : '' ?>> Remember me for 7 days</label>
        <button class="btn-red btn-block" type="submit">Sign In</button>
    </form>

    <div class="switch">Don't have an account? <a href="register.php">Register here</a></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
