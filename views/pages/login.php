<?php

declare(strict_types=1);

$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$oldEmail = (string) ($old['email'] ?? '');
?>
<section class="page-enter">
    <div class="auth-wrap">
        <div class="auth-card">
            <span class="eyebrow"><?= e(t('login_eyebrow')) ?></span>
            <h1 class="t-title-1" style="margin-bottom: 6px;"><?= e(t('login_title')) ?></h1>
            <p class="t-subhead" style="margin-bottom: var(--space-5);"><?= e(t('login_subtitle')) ?></p>

            <?php if (!empty($errors)): ?>
                <div class="form-errors" role="alert">
                    <div class="form-errors__title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 8v5M12 16.5h.01"/>
                        </svg>
                        <?= e(t('login_error_title')) ?>
                    </div>
                    <ul>
                        <?php foreach ($errors as $errorMessage): ?>
                            <li><?= e((string) $errorMessage) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="index.php?page=login" method="POST" class="form-grid" novalidate>
                <div class="form-group">
                    <label for="login-email" class="field-label"><?= e(t('field_email')) ?></label>
                    <input
                        id="login-email"
                        type="email"
                        name="email"
                        class="field<?= isset($errors['auth']) ? ' field--invalid' : '' ?>"
                        placeholder="<?= e(t('field_email_placeholder')) ?>"
                        value="<?= e($oldEmail) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="login-password" class="field-label"><?= e(t('field_password')) ?></label>
                    <input
                        id="login-password"
                        type="password"
                        name="password"
                        class="field<?= isset($errors['auth']) ? ' field--invalid' : '' ?>"
                        placeholder="<?= e(t('field_password_placeholder')) ?>"
                        required
                    >
                </div>

                <button type="submit" class="btn btn--prominent btn--block" style="margin-top: var(--space-2);"><?= e(t('login_submit')) ?></button>
            </form>

            <p class="auth-switch">
                <?= e(t('login_no_account')) ?> <a href="index.php?page=register"><?= e(t('login_register_link')) ?></a>
            </p>
        </div>
    </div>
</section>
