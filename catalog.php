<?php
require_once __DIR__ . '/includes/auth.php';
$title = 'Film Catalog';

$q = trim($_GET['q'] ?? '');
$genre = (int) ($_GET['genre'] ?? 0);
$sort = $_GET['sort'] ?? 'az';
$orders = [
    'az' => 'f.title ASC',
    'za' => 'f.title DESC',
    'newest' => 'f.releaseYear DESC, f.title ASC',
    'oldest' => 'f.releaseYear ASC, f.title ASC',
];
$order = $orders[$sort] ?? $orders['az'];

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
$sql .= ' ORDER BY ' . $order;

$stmt = $conn->prepare($sql);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$films = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$genres = $conn->query('SELECT id, name FROM Genres ORDER BY name')->fetch_all(MYSQLI_ASSOC);

require __DIR__ . '/includes/header.php';
?>
<h1 class="page-title" style="font-size:1.7rem">Film Catalog</h1>
<div class="page-sub" style="margin-bottom:20px"><?= count($films) ?> titles found</div>

<form class="filter-bar" method="get" action="catalog.php">
    <div>
        <label for="q">Search</label>
        <input type="text" id="q" name="q" placeholder="Title or director..." value="<?= e($q) ?>">
    </div>
    <div>
        <label for="genre">Genre</label>
        <select id="genre" name="genre">
            <option value="0">All Genres</option>
            <?php foreach ($genres as $g): ?>
                <option value="<?= (int) $g['id'] ?>"<?= $genre === (int) $g['id'] ? ' selected' : '' ?>><?= e($g['name']) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div>
        <label for="sort">Sort By</label>
        <select id="sort" name="sort">
            <option value="az"<?= $sort === 'az' ? ' selected' : '' ?>>Title A-Z</option>
            <option value="za"<?= $sort === 'za' ? ' selected' : '' ?>>Title Z-A</option>
            <option value="newest"<?= $sort === 'newest' ? ' selected' : '' ?>>Newest First</option>
            <option value="oldest"<?= $sort === 'oldest' ? ' selected' : '' ?>>Oldest First</option>
        </select>
    </div>
    <button class="btn-red" type="submit">Filter</button>
    <a class="btn-ghost" href="catalog.php">Reset</a>
</form>

<?php if (!$films): ?>
    <div class="empty"><p>No films match your search.</p></div>
<?php endif; ?>

<div class="film-grid">
    <?php foreach ($films as $f): ?>
    <article class="film-card">
        <div class="poster-wrap"><?= poster($f) ?></div>
        <div class="body">
            <span class="tag"><?= e($f['genre']) ?></span>
            <h3><?= e($f['title']) ?></h3>
            <div class="meta"><?= e($f['releaseYear']) ?> &middot; <?= e($f['director']) ?></div>
            <?= stock_badge($f['stock']) ?>
            <a class="btn-red" href="film.php?id=<?= (int) $f['id'] ?>">View Detail</a>
        </div>
    </article>
    <?php endforeach; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
