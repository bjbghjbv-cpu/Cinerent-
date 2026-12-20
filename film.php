<?php
require_once __DIR__ . '/includes/auth.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $conn->prepare('SELECT f.*, g.name AS genre FROM Films f JOIN Genres g ON g.id = f.genreId WHERE f.id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$film = $stmt->get_result()->fetch_assoc();
if (!$film) {
    http_response_code(404);
}

$title = $film ? $film['title'] : 'Film not found';
require __DIR__ . '/includes/header.php';

if (!$film): ?>
    <div class="empty"><div class="icon">&#127907;</div><p>This film does not exist.</p>
    <a class="btn-red" href="catalog.php">Back to Catalog</a></div>
<?php else:
    $stock = (int) $film['stock'];
    $user = current_user();
?>
<div class="breadcrumb"><a href="catalog.php">Catalog</a> / <?= e($film['title']) ?></div>
<div class="detail">
    <div class="poster-wrap"><?= poster($film) ?></div>
    <div>
        <span class="tag"><?= e($film['genre']) ?></span>
        <h1><?= e($film['title']) ?></h1>
        <div class="facts">
            <div><span class="k">Director</span><span class="v"><?= e($film['director']) ?></span></div>
            <div><span class="k">Release Year</span><span class="v"><?= e($film['releaseYear']) ?></span></div>
            <div><span class="k">Stock</span>
                <span class="v"><?= $stock > 0 ? '<span class="stock ok">&#10003; Available (' . $stock . ' copies)</span>' : '<span class="stock out">&#10005; Out of stock</span>' ?></span>
            </div>
        </div>
        <h4>Description</h4>
        <p class="desc"><?= e($film['description']) ?></p>

        <?php if (!$user): ?>
            <a class="btn-red" href="login.php">+ Add to Cart</a>
        <?php elseif ($user['role'] === 'member'): ?>
            <form method="post" action="cart_action.php">
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="film_id" value="<?= (int) $film['id'] ?>">
                <button class="btn-red" type="submit">+ Add to Cart</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php endif;
require __DIR__ . '/includes/footer.php';
