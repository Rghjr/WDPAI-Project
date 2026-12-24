<?php

declare(strict_types=1);

$rejected = $rejected ?? false;
$activated = $activated ?? false;
$mailFailed = $mailFailed ?? false;
$errors = $errors ?? [];
$oldReason = $oldReason ?? '';
$clients = $clients ?? [];
$oldActivation = $oldActivation ?? [];

$oldRole = (string) ($oldActivation['role'] ?? '');
if (!in_array($oldRole, ['ADMIN', 'TECHNICIAN', 'REPORTER'], true)) {
    $oldRole = in_array($user->requestedRole, ['ADMIN', 'TECHNICIAN', 'REPORTER'], true)
        ? (string) $user->requestedRole
        : 'REPORTER';
}
$oldCompanyMode = (string) ($oldActivation['company_mode'] ?? 'existing');
if (!in_array($oldCompanyMode, ['existing', 'new'], true)) {
    $oldCompanyMode = 'existing';
}
$oldClientId = (string) ($oldActivation['client_id'] ?? '');
$oldCompanyName = (string) ($oldActivation['company_name'] ?? $user->companyName ?? '');
$oldCompanyAddress = (string) ($oldActivation['company_address'] ?? '');
$oldCompanyCity = (string) ($oldActivation['company_city'] ?? '');
$oldCompanyLatitude = (string) ($oldActivation['company_latitude'] ?? '');
$oldCompanyLongitude = (string) ($oldActivation['company_longitude'] ?? '');
?>
        <div class="form-card">
            <header class="form-header">
                <div class="form-header__top flex-between mb-sm">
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

            <?php if ($activated && !$mailFailed): ?>
                <p class="form-success" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    Konto zostało aktywowane. Użytkownik może się już zalogować, a e-mail z informacją został wysłany.
                </p>
            <?php endif; ?>

            <?php if ($rejected && !$mailFailed): ?>
                <p class="form-success" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    Konto zostało odrzucone, a powód wysłano na adres e-mail użytkownika.
                </p>
            <?php endif; ?>

            <?php if ($mailFailed): ?>
                <p class="form-error" role="alert">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <?php if ($activated): ?>
                        Konto zostało aktywowane, ale nie udało się wysłać e-maila z informacją o możliwości logowania. Sprawdź konfigurację poczty.
                    <?php else: ?>
                        Konto zostało odrzucone, ale nie udało się wysłać e-maila z powodem. Sprawdź konfigurację poczty.
                    <?php endif; ?>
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
                <section class="card-block mt-lg" aria-labelledby="activate-account-heading">
                    <h2 id="activate-account-heading"><i class="fa-solid fa-user-check text-green" aria-hidden="true"></i> Aktywacja konta</h2>
                    <p class="text-xs text-muted mb-md">
                        Wybierz prawdziwą rolę użytkownika. Dla roli REPORTER wskaż firmę z listy albo załóż nową. Role ADMIN i TECHNICIAN nie są przypisywane do firmy (client_id = NULL).
                    </p>
                    <form action="/admin/users/<?= $user->id ?>/activate" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['form'])): ?>
                            <p class="form-error" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="activation-role">Rola systemowa (wymagana):</label>
                            <select id="activation-role" name="role" class="form-select" required aria-describedby="<?= isset($errors['role']) ? 'activation-role-error' : '' ?>">
                                <option value="ADMIN" <?= $oldRole === 'ADMIN' ? 'selected' : '' ?>>ADMIN — menedżer / dyspozytor</option>
                                <option value="TECHNICIAN" <?= $oldRole === 'TECHNICIAN' ? 'selected' : '' ?>>TECHNICIAN — technik serwisu</option>
                                <option value="REPORTER" <?= $oldRole === 'REPORTER' ? 'selected' : '' ?>>REPORTER — zgłaszający awarie</option>
                            </select>
                            <?php if (isset($errors['role'])): ?>
                                <span id="activation-role-error" class="form-error" role="alert"><?= htmlspecialchars($errors['role'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>

                        <fieldset id="activation-company-fields" class="form-section mt-lg">
                            <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-building text-blue" aria-hidden="true"></i> Firma dla roli REPORTER</legend>
                            <div class="form-group">
                                <label for="activation-company-mode">Sposób przypisania firmy:</label>
                                <select id="activation-company-mode" name="company_mode" class="form-select" aria-describedby="<?= isset($errors['company_mode']) ? 'activation-company-mode-error' : '' ?>">
                                    <option value="existing" <?= $oldCompanyMode === 'existing' ? 'selected' : '' ?>>Wybierz istniejącą firmę z listy</option>
                                    <option value="new" <?= $oldCompanyMode === 'new' ? 'selected' : '' ?>>Załóż nową firmę</option>
                                </select>
                                <?php if (isset($errors['company_mode'])): ?>
                                    <span id="activation-company-mode-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_mode'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>

                            <div id="activation-existing-company" class="form-group">
                                <label for="activation-client-id">Firma z listy:</label>
                                <select id="activation-client-id" name="client_id" class="form-select" aria-describedby="<?= isset($errors['client_id']) ? 'activation-client-id-error' : '' ?>">
                                    <option value="">— wybierz firmę —</option>
                                    <?php foreach ($clients as $client): ?>
                                        <option value="<?= $client->id ?>" <?= $oldClientId === (string) $client->id ? 'selected' : '' ?>><?= htmlspecialchars($client->name . ' — ' . $client->city, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['client_id'])): ?>
                                    <span id="activation-client-id-error" class="form-error" role="alert"><?= htmlspecialchars($errors['client_id'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>

                            <div id="activation-new-company" class="mt-lg">
                                <p class="font-bold text-sm mb-md">Dane nowej firmy</p>
                                <div class="form-group">
                                    <label for="activation-company-name">Nazwa firmy:</label>
                                    <input type="text" id="activation-company-name" name="company_name" class="form-input" maxlength="150" value="<?= htmlspecialchars($oldCompanyName, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_name']) ? 'activation-company-name-error' : '' ?>">
                                    <?php if (isset($errors['company_name'])): ?>
                                        <span id="activation-company-name-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label for="activation-company-address">Adres:</label>
                                    <input type="text" id="activation-company-address" name="company_address" class="form-input" maxlength="200" value="<?= htmlspecialchars($oldCompanyAddress, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_address']) ? 'activation-company-address-error' : '' ?>">
                                    <?php if (isset($errors['company_address'])): ?>
                                        <span id="activation-company-address-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_address'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label for="activation-company-city">Miasto:</label>
                                    <input type="text" id="activation-company-city" name="company_city" class="form-input" maxlength="100" value="<?= htmlspecialchars($oldCompanyCity, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_city']) ? 'activation-company-city-error' : '' ?>">
                                    <?php if (isset($errors['company_city'])): ?>
                                        <span id="activation-company-city-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_city'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label for="activation-company-latitude">Szerokość geograficzna (lat):</label>
                                        <input type="number" id="activation-company-latitude" name="company_latitude" class="form-input" step="any" min="-90" max="90" value="<?= htmlspecialchars($oldCompanyLatitude, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_latitude']) ? 'activation-company-latitude-error' : '' ?>">
                                        <?php if (isset($errors['company_latitude'])): ?>
                                            <span id="activation-company-latitude-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_latitude'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-group">
                                        <label for="activation-company-longitude">Długość geograficzna (lng):</label>
                                        <input type="number" id="activation-company-longitude" name="company_longitude" class="form-input" step="any" min="-180" max="180" value="<?= htmlspecialchars($oldCompanyLongitude, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_longitude']) ? 'activation-company-longitude-error' : '' ?>">
                                        <?php if (isset($errors['company_longitude'])): ?>
                                            <span id="activation-company-longitude-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_longitude'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <p class="text-xs text-muted">Zakres: szerokość od -90 do 90, długość od -180 do 180. Użyj kropki jako separatora dziesiętnego.</p>
                            </div>
                        </fieldset>

                        <div class="form-actions mt-md">
                            <a href="/admin/users" class="btn-secondary">Anuluj</a>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-user-check" aria-hidden="true"></i> Aktywuj konto
                            </button>
                        </div>
                    </form>
                </section>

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
        <script src="/js/account-activation.js" defer></script>
