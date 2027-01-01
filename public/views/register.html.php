<?php

declare(strict_types=1);

$requestedRole = $old['requested_role'] ?? 'TECHNICIAN';
if (!in_array($requestedRole, ['TECHNICIAN', 'REPORTER'], true)) {
    $requestedRole = 'TECHNICIAN';
}
$requestsReporterRole = $requestedRole === 'REPORTER';
?>

<div class="login-wrapper">
    <div class="login-card login-card--wide">

        <div class="login-brand">
            <span class="brand-icon"><i class="fa-solid fa-gears" aria-hidden="true"></i></span>
            <h1 class="text-xl font-extrabold">
                AssetFix<span class="text-blue">.AI</span>
            </h1>
            <p class="text-muted text-sm mb-sm">
                <?= htmlspecialchars(t('register.subtitle'), ENT_QUOTES, 'UTF-8') ?>
            </p>
        </div>

        <form action="/register" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <?php if (isset($errors['form'])): ?>
                <p class="form-error" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <div class="form-group">
                <label for="requested_role"><?= htmlspecialchars(t('register.role_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <select id="requested_role" name="requested_role" class="form-select" required>
                    <option value="TECHNICIAN" <?= $requestedRole === 'TECHNICIAN' ? 'selected' : '' ?>><?= htmlspecialchars(t('register.role_technician'), ENT_QUOTES, 'UTF-8') ?></option>
                    <option value="REPORTER" <?= $requestedRole === 'REPORTER' ? 'selected' : '' ?>><?= htmlspecialchars(t('register.role_reporter'), ENT_QUOTES, 'UTF-8') ?></option>
                </select>
                <span class="form-hint"><?= htmlspecialchars(t('register.role_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                <?php if (isset($errors['requested_role'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['requested_role'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </div>

            <div class="form-group" id="company-name-group"<?= $requestsReporterRole ? '' : ' hidden' ?>>
                <label for="company_name"><?= htmlspecialchars(t('register.company_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="text" id="company_name" name="company_name" class="form-input" maxlength="150" value="<?= htmlspecialchars($old['company_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"<?= $requestsReporterRole ? ' required' : ' disabled' ?> autocomplete="organization">
                <?php if (isset($errors['company_name'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['company_name'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="first_name"><?= htmlspecialchars(t('register.first_name_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" id="first_name" name="first_name" class="form-input" maxlength="80" value="<?= htmlspecialchars($old['first_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autocomplete="given-name">
                    <?php if (isset($errors['first_name'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['first_name'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="last_name"><?= htmlspecialchars(t('register.last_name_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" id="last_name" name="last_name" class="form-input" maxlength="80" value="<?= htmlspecialchars($old['last_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autocomplete="family-name">
                    <?php if (isset($errors['last_name'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['last_name'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </div>
            </div>

            <div class="form-group">
                <label for="email"><?= htmlspecialchars(t('auth.email_label'), ENT_QUOTES, 'UTF-8') ?></label>
                <input type="email" id="email" name="email" class="form-input" maxlength="150" placeholder="<?= htmlspecialchars(t('register.email_placeholder'), ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($old['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email">
                <?php if (isset($errors['email'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="password"><?= htmlspecialchars(t('register.password_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="password" id="password" name="password" class="form-input" minlength="8" maxlength="64" required autocomplete="new-password">
                    <?php if (isset($errors['password'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="password_confirm"><?= htmlspecialchars(t('register.password_confirm_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="password" id="password_confirm" name="password_confirm" class="form-input" minlength="8" maxlength="64" required autocomplete="new-password">
                    <?php if (isset($errors['password_confirm'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['password_confirm'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn-primary btn-full">
                <i class="fa-solid fa-user-plus" aria-hidden="true"></i> <?= htmlspecialchars(t('register.submit'), ENT_QUOTES, 'UTF-8') ?>
            </button>
        </form>

        <p class="text-center text-sm text-muted mt-lg">
            <?= htmlspecialchars(t('register.has_account'), ENT_QUOTES, 'UTF-8') ?>
            <a href="/login" class="auth-link"><?= htmlspecialchars(t('register.login_link'), ENT_QUOTES, 'UTF-8') ?></a>
        </p>

    </div>
</div>

<script src="/js/register-role.js" defer></script>
