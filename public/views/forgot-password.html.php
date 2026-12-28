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
                Podaj e-mail powiązany z kontem, aby otrzymać link do zmiany hasła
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
                <label for="email">E-mail służbowy:</label>
                <input type="email" id="email" name="email" class="form-input" maxlength="150" placeholder="nazwisko@assetfix.ai" value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email">
            </div>

            <button type="submit" class="btn-primary btn-full">
                <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Wyślij link do zmiany hasła
            </button>
        </form>

        <p class="text-center text-sm text-muted mt-lg">
            Pamiętasz hasło?
            <a href="/login" class="auth-link">Wróć do logowania</a>
        </p>

    </div>
</div>
