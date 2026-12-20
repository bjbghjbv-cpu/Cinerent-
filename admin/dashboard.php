<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$title = 'Dashboard';

$count = function ($sql) use ($conn) {
    return (int) $conn->query($sql)->fetch_row()[0];
};
$totalFilms = $count('SELECT COUNT(*) FROM Films');
$totalMembers = $count("SELECT COUNT(*) FROM Users WHERE role = 'member'");
$totalRentals = $count('SELECT COUNT(*) FROM Rentals');
$activeRentals = $count("SELECT COUNT(*) FROM Rentals WHERE status = 'Active'");
$totalGenres = $count('SELECT COUNT(*) FROM Genres');

require __DIR__ . '/../includes/header.php';
?>
<div class="welcome-block" style="margin-top:8px">
    <h1 class="page-title" style="font-size:2.2rem">Welcome back, <span class="welcome-name"><?= e(current_user()['username']) ?></span></h1>
    <div class="page-sub" style="font-size:1.02rem">Here's an overview of the CineRent system.</div>
</div>

<div class="stat-grid">
    <div class="stat"><div class="num"><?= $totalFilms ?></div><div class="label">Total Films</div></div>
    <div class="stat"><div class="num"><?= $totalMembers ?></div><div class="label">Members</div></div>
    <div class="stat"><div class="num"><?= $totalRentals ?></div><div class="label">Total Rentals</div></div>
    <div class="stat"><div class="num"><?= $activeRentals ?></div><div class="label">Active Rentals</div></div>
    <div class="stat"><div class="num"><?= $totalGenres ?></div><div class="label">Genres</div></div>
</div>

<div class="section-label">Management</div>
<div class="section-title">Quick Access</div>
<div class="section-bar"></div>
<div class="quick-grid">
    <a class="quick" href="films.php"><h3>Manage Films</h3><p><?= $totalFilms ?> titles</p></a>
    <a class="quick" href="genres.php"><h3>Manage Genres</h3><p><?= $totalGenres ?> categories</p></a>
    <a class="quick" href="users.php"><h3>Manage Users</h3><p><?= $totalMembers ?> members</p></a>
    <a class="quick" href="rentals.php"><h3>Manage Rentals</h3><p><?= $activeRentals ?> active</p></a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
