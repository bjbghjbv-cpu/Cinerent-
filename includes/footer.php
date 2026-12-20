</main>
<footer class="footer">
    <div class="footer-grid">
        <div>
            <div class="footer-logo">CineRent</div>
            <p class="muted">Your premier destination for DVD &amp; Blu-ray rentals.<br>Thousands of titles, one platform.</p>
        </div>
        <div>
            <h4>QUICK LINKS</h4>
            <a href="<?= base_url() ?>index.php">Home</a>
            <a href="<?= base_url() ?>catalog.php">Film Catalog</a>
            <?php if (!current_user()): ?>
                <a href="<?= base_url() ?>login.php">Login</a>
                <a href="<?= base_url() ?>register.php">Register</a>
            <?php endif; ?>
        </div>
        <div>
            <h4>CONTACT US</h4>
            <p class="muted">support@cinerent.com<br>+62 21 1234-5678<br>Jakarta, Indonesia</p>
        </div>
    </div>
    <div class="copyright">&copy; 2026 CineRent &mdash; All rights reserved.</div>
</footer>
<script src="<?= base_url() ?>assets/js/main.js"></script>
</body>
</html>
