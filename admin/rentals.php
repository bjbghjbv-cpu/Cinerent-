<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$title = 'Manage Rentals';

$rentals = $conn->query('SELECT r.id, r.borrowDate, r.dueDate, r.returnDate, r.status, u.username, u.email FROM Rentals r JOIN Users u ON u.id = r.userId ORDER BY r.id DESC')->fetch_all(MYSQLI_ASSOC);

$films = [];
$res = $conn->query('SELECT rd.rentalId, f.title FROM RentalDetails rd JOIN Films f ON f.id = rd.filmId ORDER BY f.title');
foreach ($res->fetch_all(MYSQLI_ASSOC) as $row) {
    $films[$row['rentalId']][] = $row['title'];
}

require __DIR__ . '/../includes/header.php';
?>
<div class="page-head" style="display:block">
    <div class="page-title">&#128203; Manage Rentals</div>
    <div class="page-sub"><?= count($rentals) ?> total transactions</div>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>ID</th><th>Member</th><th>Films</th><th>Borrow Date</th><th>Due Date</th><th>Return Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($rentals as $r): ?>
            <tr>
                <td><?= (int) $r['id'] ?></td>
                <td><b><?= e($r['username']) ?></b><div class="sub"><?= e($r['email']) ?></div></td>
                <td>
                    <?php foreach ($films[$r['id']] ?? [] as $title): ?>
                        <span class="chip"><?= e($title) ?></span>
                    <?php endforeach; ?>
                </td>
                <td><?= date('d M Y', strtotime($r['borrowDate'])) ?></td>
                <td><?= date('d M Y', strtotime($r['dueDate'])) ?></td>
                <td><?= $r['returnDate'] ? date('d M Y', strtotime($r['returnDate'])) : '&mdash;' ?></td>
                <td class="status-cell <?= $r['status'] === 'Active' ? 'status-active' : 'status-returned' ?>"><?= e($r['status']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
