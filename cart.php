<?php
require_once __DIR__ . '/includes/auth.php';
require_member();
$title = 'Cart'; 

$uid = (int) current_user()['id'];
$stmt = $conn->prepare('SELECT f.id, f.title, f.director, f.image, f.stock, g.name AS genre FROM CartItems c JOIN Films f ON f.id = c.filmId JOIN Genres g ON g.id = f.genreId WHERE c.userId = ? ORDER BY c.addedDate, f.title');
$stmt->bind_param('i', $uid);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$count = count($items);

require __DIR__ . '/includes/header.php';
?>
<div class="cart-wrap">
    <div class="cart-title">&#128722; My Cart</div>
    <div class="page-sub"><?= $count ?> film<?= $count === 1 ? '' : 's' ?> ready to rent</div>
    <hr style="border:0;border-top:1px solid var(--border);margin:14px 0 22px">

    <?php if (!$items): ?>
        <div class="empty">
            <div class="icon">&#128722;</div>
            <p>Your cart is empty.</p>
            <a class="btn-red" href="catalog.php">Browse Films</a>
        </div>
    <?php else: ?>
        <?php foreach ($items as $f): ?>
        <div class="cart-item">
            <div class="thumb"><?= poster($f, 'poster') ?></div>
            <div class="info">
                <h3><?= e($f['title']) ?></h3>
                <div class="meta"><?= e($f['genre']) ?> &middot; <?= e($f['director']) ?></div>
                <?= stock_badge($f['stock']) ?>
            </div>
            <form method="post" action="cart_action.php" class="inline">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="film_id" value="<?= (int) $f['id'] ?>">
                <button class="btn-danger btn-sm" type="submit">&#128465; Remove</button>
            </form>
        </div>
        <?php endforeach; ?>

        <div class="summary" style="margin-top:18px">
            <div class="line"><span>Items in cart</span><b><?= $count ?></b></div>
            <div class="line"><span>Rental period</span><b>7 days</b></div>
            <hr>
            <div class="line bold"><span>Due date</span><span><?= date('d M Y', strtotime('+7 days')) ?></span></div>
            <form method="post" action="cart_action.php">
                <input type="hidden" name="action" value="checkout">
                <button class="btn-red" type="submit">&#10003; Checkout &mdash; Confirm Rental</button>
            </form>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
