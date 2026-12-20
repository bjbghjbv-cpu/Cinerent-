<?php
require_once __DIR__ . '/includes/auth.php';
if (current_user() && current_user()['role'] === 'admin') {
    redirect('admin/dashboard.php');
}
$title = 'Home';
$films = $conn->query('SELECT f.*, g.name AS genre FROM Films f JOIN Genres g ON g.id = f.genreId ORDER BY RAND() LIMIT 6')->fetch_all(MYSQLI_ASSOC);
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
    <h1>Welcome to <span>CineRent</span></h1>
    <p>Browse thousands of DVD &amp; Blu-ray titles &mdash; rent, enjoy, return.</p>
    <a class="btn-red" href="catalog.php">Browse Catalog</a>
    <?php if (!current_user()): ?>
        <a class="btn-outline" href="register.php">Join Free</a>
    <?php endif; ?>
</section>

<section>
    <div class="section-label">Featured Tonight</div>
    <h2 class="section-title">Randomly Picked For You</h2>
    <div class="section-bar"></div>
    <div class="film-grid" style="margin-top:22px">
        <?php foreach ($films as $f): ?>
        <article class="film-card">
            <div class="poster-wrap"><?= poster($f) ?></div>
            <div class="body">
                <span class="tag"><?= e($f['genre']) ?></span>
                <h3><?= e($f['title']) ?></h3>
                <div class="meta"><?= e($f['releaseYear']) ?></div>
                <?= stock_badge($f['stock']) ?>
                <a class="btn-red" href="film.php?id=<?= (int) $f['id'] ?>">View Detail</a>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <div class="more"><a class="btn-outline" href="catalog.php">View Full Catalog &rarr;</a></div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
