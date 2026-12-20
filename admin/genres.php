<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$title = 'Manage Genres';

$errors = [];
$editId = (int) ($_GET['edit'] ?? 0);
$name = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $id = (int) ($_POST['genre_id'] ?? 0);
        $stmt = $conn->prepare('SELECT COUNT(*) FROM Films WHERE genreId = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $used = (int) $stmt->get_result()->fetch_row()[0];
        if ($used > 0) {
            set_flash("This genre can't be deleted: $used film(s) still use it.", 'error');
        } else {
            $stmt = $conn->prepare('DELETE FROM Genres WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            set_flash('Genre deleted.');
        }
        redirect('admin/genres.php');
    }

    if ($action === 'save') {
        $editId = (int) ($_POST['genre_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            $errors['name'] = 'Genre name is required.';
        } elseif (mb_strlen($name) > 30) {
            $errors['name'] = 'Genre name must be at most 30 characters.';
        } else {
            $stmt = $conn->prepare('SELECT id FROM Genres WHERE name = ? AND id <> ?');
            $stmt->bind_param('si', $name, $editId);
            $stmt->execute();
            if ($stmt->get_result()->fetch_assoc()) {
                $errors['name'] = 'This genre name already exists.';
            }
        }
        if (!$errors) {
            if ($editId > 0) {
                $stmt = $conn->prepare('UPDATE Genres SET name = ? WHERE id = ?');
                $stmt->bind_param('si', $name, $editId);
                $stmt->execute();
                set_flash('Genre updated.');
            } else {
                $stmt = $conn->prepare('INSERT INTO Genres (name) VALUES (?)');
                $stmt->bind_param('s', $name);
                $stmt->execute();
                set_flash('Genre added.');
            }
            redirect('admin/genres.php');
        }
    }
}

// Inline edit: load the genre into the left-hand form (only on a plain GET)
if ($editId > 0 && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $conn->prepare('SELECT name FROM Genres WHERE id = ?');
    $stmt->bind_param('i', $editId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    if ($row) {
        $name = $row['name'];
    } else {
        $editId = 0;
    }
}

$genres = $conn->query('SELECT g.id, g.name, COUNT(f.id) AS films FROM Genres g LEFT JOIN Films f ON f.genreId = g.id GROUP BY g.id, g.name ORDER BY g.id')->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/../includes/header.php';
?>
<div class="page-title" style="margin-bottom:20px">&#127991; Manage Genres</div>

<div class="genre-layout">
    <section class="card" style="align-self:start">
        <h3><?= $editId ? 'Edit Genre' : 'Add Genre' ?></h3>
        <div class="page-sub" style="margin:4px 0 18px"><?= $editId ? 'Update the genre name' : 'Create a new genre category' ?></div>
        <form method="post" action="genres.php<?= $editId ? '?edit=' . $editId : '' ?>" novalidate>
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="genre_id" value="<?= $editId ?>">
            <div class="form-group<?= has_error($errors, 'name') ?>">
                <label for="name">Genre Name <span class="req">*</span></label>
                <input type="text" id="name" name="name" placeholder="Max 30 characters" value="<?= e($name) ?>">
                <?= field_error($errors, 'name') ?>
            </div>
            <button class="btn-red btn-block" type="submit"><?= $editId ? 'Save Changes' : 'Add Genre' ?></button>
            <?php if ($editId): ?>
                <a class="btn-ghost btn-block" style="margin-top:8px" href="genres.php">Cancel</a>
            <?php endif; ?>
        </form>
    </section>

    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Genre Name</th><th>Films</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($genres as $i => $g): ?>
                <tr>
                    <td class="muted"><?= $i + 1 ?></td>
                    <td><b><?= e($g['name']) ?></b></td>
                    <td><?= (int) $g['films'] ?> film<?= (int) $g['films'] === 1 ? '' : 's' ?></td>
                    <td>
                        <div class="actions">
                            <a class="btn-outline btn-sm" href="genres.php?edit=<?= (int) $g['id'] ?>">Edit</a>
                            <form method="post" action="genres.php" class="inline" data-confirm="Delete this genre?">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="genre_id" value="<?= (int) $g['id'] ?>">
                                <button class="btn-danger btn-sm" type="submit">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
