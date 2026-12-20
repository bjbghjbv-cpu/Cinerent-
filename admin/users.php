<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$title = 'Manage Users';
$me = (int) current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int) ($_POST['user_id'] ?? 0);
    if ($id === $me) {
        set_flash("You can't delete your own account here.", 'error');
    } else {
        // CartItems and Rentals cascade with the user
        $stmt = $conn->prepare('DELETE FROM Users WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        set_flash($stmt->affected_rows ? 'User deleted.' : 'User not found.', $stmt->affected_rows ? 'success' : 'error');
    }
    redirect('admin/users.php');
}

$users = $conn->query('SELECT id, username, email, gender, dateOfBirth, role, createdAt FROM Users ORDER BY id')->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/../includes/header.php';
?>
<div class="page-head" style="display:block">
    <div class="page-title">&#128101; Manage Users</div>
    <div class="page-sub"><?= count($users) ?> users registered</div>
</div>

<div class="table-wrap">
    <table>
        <thead><tr><th>#</th><th>Username</th><th>Email</th><th>Gender</th><th>Date of Birth</th><th>Role</th><th>Joined</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($users as $i => $u): ?>
            <tr>
                <td class="muted"><?= $i + 1 ?></td>
                <td><b><?= e($u['username']) ?></b></td>
                <td><?= e($u['email']) ?></td>
                <td><?= e($u['gender']) ?></td>
                <td><?= date('d M Y', strtotime($u['dateOfBirth'])) ?></td>
                <td><span class="role-badge <?= $u['role'] === 'admin' ? 'role-admin' : 'role-member' ?>"><?= e(ucfirst($u['role'])) ?></span></td>
                <td><?= date('d M Y', strtotime($u['createdAt'])) ?></td>
                <td>
                    <?php if ((int) $u['id'] === $me): ?>
                        <span class="muted">You</span>
                    <?php else: ?>
                        <form method="post" action="users.php" class="inline" data-confirm="Delete this user and their rentals and cart?">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                            <button class="btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
