<?php

declare(strict_types=1);
?>
<div class="login-wrapper">
    <div class="login-card">

        <div class="login-brand">
            <span class="brand-icon"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
            <h1 class="text-xl font-extrabold">
                AssetFix<span class="text-blue">.AI</span>
            </h1>
            <p class="text-muted text-sm mb-sm">
                <?= htmlspecialchars(t('reset_password.subtitle'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

        <?php if (isset($error) && is_string($error) && $error !== ''): ?>
            <p class="form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <?php if ($tokenValid): ?>
            <form action="/reset-password" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="password"><?= htmlspecialchars(t('reset_password.password_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="password" id="password" name="password" class="form-input" minlength="8" maxlength="64" required autocomplete="new-password">
                    <span class="form-hint"><?= htmlspecialchars(t('reset_password.password_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (isset($errors['password'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password_confirm"><?= htmlspecialchars(t('reset_password.password_confirm_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-input" minlength="8" maxlength="64" required autocomplete="new-password">
                    <?php if (isset($errors['password_confirm'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['password_confirm'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </div>

                <button type="submit" class="btn-primary btn-full">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i> <?= htmlspecialchars(t('reset_password.submit'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </form>
        <?php endif; ?>

        <p class="text-center text-sm text-muted mt-lg">
            <a href="/forgot-password" class="auth-link"><?= htmlspecialchars(t('reset_password.send_new_link'), ENT_QUOTES, 'UTF-8') ?></a>
            &nbsp;·&nbsp;
            <a href="/login" class="auth-link"><?= htmlspecialchars(t('auth.back_to_login'), ENT_QUOTES, 'UTF-8') ?></a>
        </p>

    </div>
</div>
