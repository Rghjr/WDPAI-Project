<?php

declare(strict_types=1);
?>
<div class="login-wrapper">
        <div class="login-card">
            
            <div class="login-brand">
                <span class="brand-icon"><i class="fa-solid fa-gears" aria-hidden="true"></i></span>
                <h1 class="text-xl font-extrabold">
                    AssetFix<span class="text-blue">.AI</span>
                </h1>
                <p class="text-muted text-sm mb-sm">
                    <?= htmlspecialchars(t('login.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>

            <form action="/login" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <?php if (isset($info) && is_string($info) && $info !== ''): ?>
                    <p class="form-success" role="status"><?= htmlspecialchars($info, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <?php if (isset($error) && is_string($error) && $error !== ''): ?>
                    <p class="form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <div class="form-group">
                    <label for="email"><?= htmlspecialchars(t('auth.email_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="email" id="email" name="email" class="form-input" placeholder="<?= htmlspecialchars(t('login.email_placeholder'), ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>" required autocomplete="email">
                </div>

                <div class="form-group">
                    <div class="flex-between">
                        <label for="password"><?= htmlspecialchars(t('login.password_label'), ENT_QUOTES, 'UTF-8') ?></label>
                        <a href="/forgot-password" class="text-muted text-xs"><?= htmlspecialchars(t('login.forgot_password'), ENT_QUOTES, 'UTF-8') ?></a>
                    </div>
                    <input type="password" id="password" name="password" class="form-input" placeholder="••••••••••••" required autocomplete="current-password">
                </div>

                <div class="flex-row mb-lg">
                    <input type="checkbox" id="remember" name="remember" value="1" class="form-checkbox">
                    <label for="remember" class="text-muted text-sm cursor-pointer">
                        <?= htmlspecialchars(t('login.remember'), ENT_QUOTES, 'UTF-8') ?>
                    </label>
                </div>

                <button type="submit" class="btn-primary btn-full">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i> <?= htmlspecialchars(t('login.submit'), ENT_QUOTES, 'UTF-8') ?>
                </button>
            </form>

            <p class="text-center text-sm text-muted mt-lg">
                <?= htmlspecialchars(t('login.no_account'), ENT_QUOTES, 'UTF-8') ?>
                <a href="/register" class="auth-link"><?= htmlspecialchars(t('login.register_link'), ENT_QUOTES, 'UTF-8') ?></a>
            </p>

            <!-- Konta demonstracyjne dla oceniającego (Kryterium 20 i 23) -->
            <?php if ($showDemoAccounts): ?>
            <?php
            $demoAccounts = [
                ['role' => 'ADMIN', 'name' => 'Janina Wiśniewska', 'email' => 'admin@assetfix.ai', 'badge' => 'badge-blue'],
                ['role' => 'ADMIN', 'name' => 'Tomasz Kaczmarek', 'email' => 'tomasz.kaczmarek@assetfix.ai', 'badge' => 'badge-blue'],
                ['role' => 'TECHNICIAN', 'name' => 'Piotr Kowalski', 'email' => 'piotr.kowalski@assetfix.ai', 'badge' => 'badge-green'],
                ['role' => 'TECHNICIAN', 'name' => 'Marek Nowak', 'email' => 'marek.nowak@assetfix.ai', 'badge' => 'badge-green'],
                ['role' => 'TECHNICIAN', 'name' => 'Anna Zielińska', 'email' => 'anna.zielinska@assetfix.ai', 'badge' => 'badge-green'],
                ['role' => 'TECHNICIAN', 'name' => 'Łukasz Wójcik', 'email' => 'lukasz.wojcik@assetfix.ai', 'badge' => 'badge-green'],
                ['role' => 'TECHNICIAN', 'name' => 'Karolina Mazur', 'email' => 'karolina.mazur@assetfix.ai', 'badge' => 'badge-green'],
                ['role' => 'TECHNICIAN', 'name' => 'Dawid Lewandowski', 'email' => 'dawid.lewandowski@assetfix.ai', 'badge' => 'badge-green'],
            ];
            $demoPassword = 'AssetFix2026!';
            ?>
            <div class="demo-credentials">
                <div class="demo-title">
                    <i class="fa-solid fa-key" aria-hidden="true"></i> <?= htmlspecialchars(t('login.demo_title'), ENT_QUOTES, 'UTF-8') ?>
                </div>
                <p class="text-muted text-xs mb-sm text-center">
                    <?= htmlspecialchars(t('login.demo_shared_password'), ENT_QUOTES, 'UTF-8') ?> <strong><?= htmlspecialchars($demoPassword, ENT_QUOTES, 'UTF-8') ?></strong>
                </p>
                <div class="demo-badges">
                    <?php foreach ($demoAccounts as $account): ?>
                        <div class="demo-account-pill" onclick="document.getElementById('email').value='<?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?>'; document.getElementById('password').value='<?= htmlspecialchars($demoPassword, ENT_QUOTES, 'UTF-8') ?>';">
                            <div>
                                <strong><?= htmlspecialchars($account['name'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($account['role'], ENT_QUOTES, 'UTF-8') ?>)</strong>
                                <div class="text-muted text-xs"><?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <span class="<?= htmlspecialchars($account['badge'], ENT_QUOTES, 'UTF-8') ?> text-xs"><?= htmlspecialchars(t('login.demo_insert'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
</div>
