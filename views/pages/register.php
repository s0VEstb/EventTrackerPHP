<?php

declare(strict_types=1);

$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];
$oldFullName = (string) ($old['full_name'] ?? '');
$oldEmail = (string) ($old['email'] ?? '');
?>
<section class="page-enter">
    <div class="auth-wrap">
        <div class="auth-card">
            <span class="eyebrow">Новый профиль</span>
            <h1 class="t-title-1" style="margin-bottom: 6px;">Регистрация</h1>
            <p class="t-subhead" style="margin-bottom: var(--space-5);">Создайте аккаунт участника, чтобы записываться на мероприятия.</p>

            <?php if (!empty($errors)): ?>
                <div class="form-errors" role="alert">
                    <div class="form-errors__title">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/>
                            <path d="M12 8v5M12 16.5h.01"/>
                        </svg>
                        Проверьте заполнение формы
                    </div>
                    <ul>
                        <?php foreach ($errors as $errorMessage): ?>
                            <li><?= e((string) $errorMessage) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="index.php?page=register" method="POST" class="form-grid" novalidate>
                <div class="form-group">
                    <label for="reg-name" class="field-label">Имя и фамилия</label>
                    <input
                        id="reg-name"
                        type="text"
                        name="full_name"
                        class="field<?= isset($errors['full_name']) ? ' field--invalid' : '' ?>"
                        placeholder="Айгерим Нурланова"
                        value="<?= e($oldFullName) ?>"
                        <?= isset($errors['full_name']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['full_name'])): ?>
                        <span class="field-error"><?= e((string) $errors['full_name']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="reg-email" class="field-label">Email</label>
                    <input
                        id="reg-email"
                        type="email"
                        name="email"
                        class="field<?= isset($errors['email']) ? ' field--invalid' : '' ?>"
                        placeholder="name@university.edu"
                        value="<?= e($oldEmail) ?>"
                        <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['email'])): ?>
                        <span class="field-error"><?= e((string) $errors['email']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="reg-password" class="field-label">Пароль</label>
                    <input
                        id="reg-password"
                        type="password"
                        name="password"
                        class="field<?= isset($errors['password']) ? ' field--invalid' : '' ?>"
                        placeholder="Минимум 6 символов"
                        <?= isset($errors['password']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['password'])): ?>
                        <span class="field-error"><?= e((string) $errors['password']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="reg-password-confirm" class="field-label">Повторите пароль</label>
                    <input
                        id="reg-password-confirm"
                        type="password"
                        name="password_confirm"
                        class="field<?= isset($errors['password_confirm']) ? ' field--invalid' : '' ?>"
                        placeholder="Повторите пароль"
                        <?= isset($errors['password_confirm']) ? 'aria-invalid="true"' : '' ?>
                        required
                    >
                    <?php if (isset($errors['password_confirm'])): ?>
                        <span class="field-error"><?= e((string) $errors['password_confirm']) ?></span>
                    <?php endif; ?>
                </div>

                <button type="submit" class="btn btn--prominent btn--block" style="margin-top: var(--space-2);">Создать аккаунт</button>
            </form>

            <p class="auth-switch">
                Уже есть аккаунт? <a href="index.php?page=login">Войти</a>
            </p>
        </div>
    </div>
</section>
