<?php
// Shared <head> and top navigation. Set $title before including.
require_once __DIR__ . '/auth.php';
$navUser = current_user();
$base = base_url();
$cartCount = 0;
if ($navUser && $navUser['role'] === 'member') {
    $stmt = $conn->prepare('SELECT COUNT(*) AS c FROM CartItems WHERE userId = ?');
    $stmt->bind_param('i', $navUser['id']);
    $stmt->execute();
    $cartCount = (int) $stmt->get_result()->fetch_assoc()['c'];
}
$current = basename($_SERVER['SCRIPT_NAME']);
$isActive = function (...$files) use ($current) {
    return in_array($current, $files, true) ? ' class="active"' : '';
};
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'CineRent') ?> | CineRent</title>
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
</head>
<body>
<header class="topbar">
    <a class="logo" href="<?= $base ?>index.php">CineRent</a>
    <button class="menu-toggle" type="button" aria-label="Toggle menu" aria-expanded="false">&#9776;</button>
    <nav class="nav">
        <a href="<?= $base ?>index.php"<?= $isActive('index.php') ?>>Home</a>
        <a href="<?= $base ?>catalog.php"<?= $isActive('catalog.php', 'film.php') ?>>Film Catalog</a>
        <?php if (!$navUser): ?>
        <?php elseif ($navUser['role'] === 'admin'): ?>
            <a href="<?= $base ?>admin/dashboard.php"<?= $isActive('dashboard.php') ?>>Dashboard</a>
        <?php else: ?>
            <a href="<?= $base ?>cart.php"<?= $isActive('cart.php') ?>>Cart<?php if ($cartCount > 0): ?> <span class="badge-count"><?= $cartCount ?></span><?php endif; ?></a>
            <a href="<?= $base ?>rentals.php"<?= $isActive('rentals.php') ?>>My Rentals</a>
        <?php endif; ?>
    </nav>
    <div class="account">
        <?php if (!$navUser): ?>
            <a class="link-red" href="<?= $base ?>login.php">Login</a>
            <a class="btn-red" href="<?= $base ?>register.php">Register</a>
        <?php else: ?>
            <a class="user-link" href="<?= $base ?>profile.php">&#128100; <?= e($navUser['username']) ?></a>
            <span class="pill <?= $navUser['role'] === 'admin' ? 'pill-admin' : 'pill-member' ?>"><?= e(ucfirst($navUser['role'])) ?></span>
            <a class="logout" href="<?= $base ?>logout.php">Logout</a>
        <?php endif; ?>
    </div>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?>"><span><?= e($flash['msg']) ?></span><button type="button" class="alert-close" aria-label="Close">&times;</button></div>
<?php endif; ?>
