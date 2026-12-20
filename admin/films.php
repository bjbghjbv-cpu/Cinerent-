<?php
require_once __DIR__ . '/../includes/auth.php';
require_admin();
$title = 'Manage Films';

// Delete a film (cart and rental rows cascade; the poster file is removed too)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $id = (int) ($_POST['film_id'] ?? 0);
    $stmt = $conn->prepare('SELECT title, image FROM Films WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    if ($film = $stmt->get_result()->fetch_assoc()) {
        $stmt = $conn->prepare('DELETE FROM Films WHERE id = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        if (!empty($film['image'])) {
            @unlink(__DIR__ . '/../uploads/posters/' . $film['image']);
        }
        set_flash('"' . $film['title'] . '" was deleted.');
    } else {
        set_flash('Film not found.', 'error');
    }
    redirect('admin/films.php');
}

$q = trim($_GET['q'] ?? '');
$genre = (int) ($_GET['genre'] ?? 0);
$sql = 'SELECT f.*, g.name AS genre FROM Films f JOIN Genres g ON g.id = f.genreId WHERE 1=1';
$types = '';
$params = [];
if ($q !== '') {
    $sql .= ' AND (f.title LIKE ? OR f.director LIKE ?)';
    $like = '%' . $q . '%';
    $params[] = $like;
    $params[] = $like;
    $types .= 'ss';
}
if ($genre > 0) {
    $sql .= ' AND f.genreId = ?';
    $params[] = $genre;
    $types .= 'i';
}
$sql .= ' ORDER BY f.title';
$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$films = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$genres = $conn->query('SELECT id, name FROM Genres ORDER BY name')->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/../includes/header.php';
?>
<div class="page-head">
    <div>
        <div class="page-title">Manage Films</div>
        <div class="page-sub"><?= count($films) ?> films found</div>
    </div>
    <a class="btn-red" href="film_form.php">+ Add New Film</a>
</div>

<form class="toolbar" method="get" action="films.php">
    <div class="grow">
        <label for="q">&nbsp;</label>
        <input type="text" id="q" name="q" placeholder="Search by title or director..." value="<?= e($q) ?>">
    </div>
    <div style="width:220px">
        <label for="genre">&nbsp;</label>
        <select id="genre" name="genre">
            <option value="0">All Genres</option>
            <?php foreach ($genres as $g): ?>
                <option value="<?= (int) $g['id'] ?>"<?= $genre === (int) $g['id'] ? ' selected' : '' ?>><?= e($g['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button class="btn-red" type="submit">Search</button>
    <a class="btn-ghost" href="films.php">Reset</a>
</form>

<div class="table-wrap">
    <table>
        <thead><tr><th>Poster</th><th>Title</th><th>Genre</th><th>Director</th><th>Year</th><th>Stock</th><th>Actions</th></tr></thead>
        <tbody>
        <?php foreach ($films as $f): ?>
            <tr>
                <td><?= poster($f, 'thumb-sm') ?></td>
                <td><b><?= e($f['title']) ?></b></td>
                <td><?= e($f['genre']) ?></td>
                <td><?= e($f['director']) ?></td>
                <td><?= e($f['releaseYear']) ?></td>
                <td><?= (int) $f['stock'] ?></td>
                <td>
                    <div class="actions">
                        <a class="btn-outline btn-sm" href="film_form.php?id=<?= (int) $f['id'] ?>">Edit</a>
                        <form method="post" action="films.php" class="inline" data-confirm="Delete this film?">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="film_id" value="<?= (int) $f['id'] ?>">
                            <button class="btn-danger btn-sm" type="submit">Delete</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$films): ?>
            <tr><td colspan="7" class="center muted">No films match your search.</td></tr>
        <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
