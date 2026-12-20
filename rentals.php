<?php
require_once __DIR__ . '/includes/auth.php';
require_member();
$title = 'My Rentals';

$uid = (int) current_user()['id'];
$stmt = $conn->prepare('SELECT * FROM Rentals WHERE userId = ? ORDER BY id DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$rentals = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Load every film for these rentals in one query, then group by rental id.
$films = [];
$stmt = $conn->prepare('SELECT rd.rentalId, f.title FROM RentalDetails rd JOIN Films f ON f.id = rd.filmId JOIN Rentals r ON r.id = rd.rentalId WHERE r.userId = ? ORDER BY f.title');
$stmt->bind_param('i', $uid);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $row) {
    $films[$row['rentalId']][] = $row['title'];
}

require __DIR__ . '/includes/header.php';
?>
<div class="page-head" style="display:block">
    <div class="page-title">&#127916; My Rentals</div>
    <div class="page-sub">Your full rental history</div>
</div>

<?php if (!$rentals): ?>
    <div class="empty">
        <div class="icon">&#127916;</div>
        <p>You haven't rented anything yet.</p>
        <a class="btn-red" href="catalog.php">Browse Films</a>
    </div>
<?php endif; ?>

<?php foreach ($rentals as $r):
    $active = $r['status'] === 'Active';
?>
<div class="rental-card">
    <div class="kicker">Rental #<?= (int) $r['id'] ?></div>
    <div class="dates">
        Borrowed: <b><?= date('d M Y', strtotime($r['borrowDate'])) ?></b> &middot;
        Due: <b><?= date('d M Y', strtotime($r['dueDate'])) ?></b>
        <?php if ($r['returnDate']): ?>
            &middot; Returned: <b><?= date('d M Y', strtotime($r['returnDate'])) ?></b>
        <?php endif; ?>
    </div>
    <div class="<?= $active ? 'status-active' : 'status-returned' ?>"><?= $active ? '&#9654; Active' : '&#10003; Returned' ?></div>
    <?php foreach ($films[$r['id']] ?? [] as $title): ?>
        <div class="film-chip"><?= e($title) ?></div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
