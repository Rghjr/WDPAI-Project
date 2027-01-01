<?php

declare(strict_types=1);
?>
<div class="login-wrapper">
    <div class="login-card">

        <div class="login-brand">
            <span class="brand-icon"><i class="fa-solid fa-key" aria-hidden="true"></i></span>
            <h1 class="text-xl font-extrabold">
                AssetFix<span class="text-blue">.AI</span>
            </h1>
            <p class="text-muted text-sm mb-sm">
                <?= htmlspecialchars(t('forgot_password.subtitle'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

        <form action="/forgot-password" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <?php if (isset($info) && is_string($info) && $info !== ''): ?>
                <p class="form-success" role="status"><?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <?php if (isset($error) && is_string($error) && $error !== ''): ?>
                <p class="form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div class="form-group">
                <label for="email"><?= htmlspecialchars(t('auth.email_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="email" id="email" name="email" class="form-input" maxlength="150" placeholder="<?= htmlspecialchars(t('forgot_password.email_placeholder'), ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email">
            </div>

            <button type="submit" class="btn-primary btn-full">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?= htmlspecialchars(t('forgot_password.submit'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </form>

        <p class="text-center text-sm text-muted mt-lg">
            <?= htmlspecialchars(t('forgot_password.remember_password'), ENT_QUOTES, 'UTF-8') ?>
            <a href="/login" class="auth-link"><?= htmlspecialchars(t('auth.back_to_login'), ENT_QUOTES, 'UTF-8') ?></a>
        </p>

    </div>
</div>
