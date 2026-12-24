<?php

declare(strict_types=1);

$rejected = $rejected ?? false;
$mailFailed = $mailFailed ?? false;
$errors = $errors ?? [];
$oldReason = $oldReason ?? '';
?>
        <div class="form-card">
            <header class="form-header">
                <div class="flex-between mb-sm">
                    <a href="/admin/users" class="btn-secondary btn-sm">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Wróć do listy użytkowników
                    </a>
                    <span class="<?= $user->accountStatus->badgeClass() ?>">
                        <i class="fa-solid <?= $user->accountStatus->iconClass() ?>" aria-hidden="true"></i>
                        <?= htmlspecialchars($user->accountStatus->label(), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <h1><i class="fa-solid fa-id-card text-blue" aria-hidden="true"></i> <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <p>Karta konta użytkownika oraz decyzja o aktywacji konta oczekującego.</p>
            </header>

            <?php if ($rejected): ?>
                <p class="form-success" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    Konto zostało odrzucone, a powód wysłano na adres e-mail użytkownika.
                </p>
            <?php endif; ?>

            <?php if ($mailFailed): ?>
                <p class="form-error" role="alert">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    Konto zostało odrzucone, ale nie udało się wysłać e-maila z powodem. Sprawdź konfigurację poczty.
                </p>
            <?php endif; ?>

            <section class="card-block mb-lg" aria-label="Dane konta">
                <div class="meta-grid">
                    <div class="meta-item">
                        <div class="meta-label">Imię i nazwisko</div>
                        <div class="meta-value font-bold"><?= htmlspecialchars($user->fullName(), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Adres e-mail</div>
                        <div class="meta-value font-mono"><?= htmlspecialchars($user->email, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Rola systemowa</div>
                        <div class="meta-value">
                            <span class="<?= $user->isAdmin() ? 'badge-red' : 'badge-blue' ?> font-bold"><?= htmlspecialchars($user->roleName, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Prośba o rolę</div>
                        <div class="meta-value"><?= htmlspecialchars($user->requestedRole ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Nazwa firmy</div>
                        <div class="meta-value"><?= htmlspecialchars($user->companyName ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Telefon</div>
                        <div class="meta-value font-mono"><?= htmlspecialchars($user->phone ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Rejon operacyjny</div>
                        <div class="meta-value"><?= htmlspecialchars($user->baseLocation ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label">Konto utworzone</div>
                        <div class="meta-value"><?= htmlspecialchars(substr($user->createdAt, 0, 10) ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
            </section>

            <?php if ($user->accountStatus === \App\Model\AccountStatus::REJECTED): ?>
                <section class="card-block" aria-labelledby="rejection-reason-heading">
                    <h2 id="rejection-reason-heading"><i class="fa-solid fa-circle-xmark text-red" aria-hidden="true"></i> Powód odrzucenia</h2>
                    <?php if ($user->rejectionReason !== null && $user->rejectionReason !== ''): ?>
                        <p class="mt-sm"><?= nl2br(htmlspecialchars($user->rejectionReason, ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php else: ?>
                        <p class="text-muted mt-sm">Brak zapisanego powodu odrzucenia.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($user->isPending()): ?>
                <section class="card-block mt-lg" aria-labelledby="reject-account-heading">
                    <h2 id="reject-account-heading"><i class="fa-solid fa-user-xmark text-red" aria-hidden="true"></i> Odrzucenie konta</h2>
                    <p class="text-xs text-muted mb-md">
                        Konto oczekuje na aktywację. Odrzucenie wymaga podania powodu, który zostanie wysłany użytkownikowi e-mailem. Odrzucone konto nie może się zalogować.
                    </p>
                    <form action="/admin/users/<?= $user->id ?>/reject" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['form'])): ?>
                            <p class="form-error" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="reason">Powód odrzucenia (wymagany):</label>
                            <textarea id="reason" name="reason" class="form-textarea" rows="4" maxlength="500" required aria-describedby="reason-hint<?= isset($errors['reason']) ? ' reason-error' : '' ?>"><?= htmlspecialchars($oldReason, ENT_QUOTES, 'UTF-8') ?></textarea>
                            <span id="reason-hint" class="text-xs text-muted">Maksymalnie 500 znaków. Powód trafi do wiadomości e-mail.</span>
                            <?php if (isset($errors['reason'])): ?>
                                <span id="reason-error" class="form-error" role="alert"><?= htmlspecialchars($errors['reason'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="form-actions mt-md">
                            <a href="/admin/users" class="btn-secondary">Anuluj</a>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-user-xmark" aria-hidden="true"></i> Odrzuć konto
                            </button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        </div>
