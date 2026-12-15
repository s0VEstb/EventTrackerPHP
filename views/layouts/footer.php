<?php

declare(strict_types=1);

$isLoggedIn = is_array($currentUser ?? null);
$isUserAdmin = $isLoggedIn && (($currentUser['role'] ?? '') === 'admin');
?>
    </div>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <span><?= e(t('footer_copy', ['year' => date('Y')])) ?></span>
        <div class="footer-links">
            <a href="index.php?page=home"><?= e(t('nav_home')) ?></a>
            <a href="index.php?page=events"><?= e(t('nav_catalog')) ?></a>
            <?php if (!$isLoggedIn): ?>
                <a href="index.php?page=login"><?= e(t('nav_login')) ?></a>
            <?php else: ?>
                <a href="index.php?page=my_events"><?= e(t('nav_my_events')) ?></a>
            <?php endif; ?>
        </div>
    </div>
</footer>

<!-- Нижняя панель навигации для мобильных экранов (< 768px) -->
<nav class="tabbar glass" aria-label="<?= e(t('tabbar_aria')) ?>">
    <a href="index.php?page=home" class="tab"<?= nav_current_attr('home') ?>>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 10.5L12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>
        </svg>
        <?= e(t('nav_home')) ?>
    </a>
    <a href="index.php?page=events" class="tab"<?= nav_current_attr('events') ?>>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="4" width="18" height="18" rx="4"/>
            <path d="M16 2v4M8 2v4M3 10h18"/>
        </svg>
        <?= e(t('nav_catalog')) ?>
    </a>
    <?php if (!$isLoggedIn): ?>
        <a href="index.php?page=login" class="tab"<?= nav_current_attr('login') ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="8" r="4"/>
                <path d="M4 20c1.8-4 14.2-4 16 0"/>
            </svg>
            <?= e(t('nav_login')) ?>
        </a>
    <?php else: ?>
        <a href="index.php?page=my_events" class="tab"<?= nav_current_attr('my_events') ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M9 11l3 3L22 4"/>
                <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
            </svg>
            <?= e(t('nav_my_events_short')) ?>
        </a>
    <?php endif; ?>
    <?php if ($isUserAdmin): ?>
        <a href="index.php?page=admin" class="tab"<?= nav_current_attr('admin') ?>>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                <rect x="14" y="14" width="7" height="7" rx="1.5"/>
            </svg>
            <?= e(t('nav_admin_short')) ?>
        </a>
    <?php endif; ?>
</nav>

<script>
    (function () {
        var themeBtn = document.getElementById('theme-toggle');
        if (themeBtn) {
            themeBtn.addEventListener('click', function () {
                var current = document.documentElement.getAttribute('data-theme');
                var next = current === 'dark' ? 'light' : 'dark';
                document.documentElement.setAttribute('data-theme', next);
                localStorage.setItem('theme', next);
                themeBtn.setAttribute('aria-pressed', String(next === 'dark'));
            });
        }

        var langSelect = document.getElementById('lang-switcher');
        if (langSelect) {
            langSelect.addEventListener('change', function () {
                var url = new URL(window.location.href);
                url.searchParams.set('set_lang', langSelect.value);
                window.location.href = url.toString();
            });
        }
    })();
</script>

</body>
</html>
