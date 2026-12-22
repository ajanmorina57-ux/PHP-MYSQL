</main>
<?php if ($isAdminLayout): ?>
        </div>
    </div>
<?php else: ?>
    <footer class="site-footer">
        <div class="site-width footer-inner">
            <a class="brand" href="<?= e(app_url('public/index.php')) ?>">
                <span class="brand-mark" aria-hidden="true"></span>
                <span>Autohaus <strong>Murina</strong></span>
            </a>
            <nav aria-label="Footer">
                <a href="<?= e(app_url('public/index.php#inventory')) ?>">Vehicle catalog</a>
                <?php if ($viewer && $viewer['role'] === 'user'): ?>
                    <a href="<?= e(app_url('public/inbox.php')) ?>">My inbox</a>
                <?php elseif (!$viewer): ?>
                    <a href="<?= e(app_url('public/login.php')) ?>">Log in</a>
                <?php endif; ?>
            </nav>
            <p>School project. Demonstration listings are clearly marked.</p>
        </div>
    </footer>
<?php endif; ?>
</body>
</html>
