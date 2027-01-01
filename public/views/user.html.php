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
$certificates = $certificates ?? [];
$certificateTypes = $certificateTypes ?? [];
$oldCertificate = $oldCertificate ?? [];
$certificateSaved = $certificateSaved ?? false;
$certificateDeleted = $certificateDeleted ?? false;
$currentUserId = (int) ($currentUserId ?? 0);
$isSelf = $currentUserId === $user->id;
$canManageBlock = in_array($user->accountStatus, [\App\Model\AccountStatus::ACTIVE, \App\Model\AccountStatus::BLOCKED], true);
$isBlocked = $user->accountStatus === \App\Model\AccountStatus::BLOCKED;
$oldCertificateTypeId = (string) ($oldCertificate['certificate_type_id'] ?? '');
$oldCertificateNumber = (string) ($oldCertificate['certificate_number'] ?? '');
$oldCertificateIssuedOn = (string) ($oldCertificate['issued_on'] ?? '');
$oldCertificateValidUntil = (string) ($oldCertificate['valid_until'] ?? '');
?>
        <div class="form-card">
            <header class="form-header">
                <div class="form-header__top flex-between mb-sm">
                    <a href="/admin/users" class="btn-secondary btn-sm">
                        <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.back'), ENT_QUOTES, 'UTF-8') ?>
                    </a>
                    <span class="<?= $user->accountStatus->badgeClass() ?>">
                        <i class="fa-solid <?= $user->accountStatus->iconClass() ?>" aria-hidden="true"></i>
                        <?= htmlspecialchars(t('account_status.' . strtolower($user->accountStatus->value)), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <h1><i class="fa-solid fa-id-card text-blue" aria-hidden="true"></i> <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <p><?= htmlspecialchars(t('user_card.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </header>

            <?php if ($activated && !$mailFailed): ?>
                <p class="form-success" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('user_card.activated'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($rejected && !$mailFailed): ?>
                <p class="form-success" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('user_card.rejected'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($certificateSaved): ?>
                <p class="form-success" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('user_card.certificate_saved'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($certificateDeleted): ?>
                <p class="form-success" role="status">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('user_card.certificate_deleted'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <?php if ($mailFailed): ?>
                <p class="form-error" role="alert">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <?php if ($activated): ?>
                        <?= htmlspecialchars(t('user_card.activated_mail_failed'), ENT_QUOTES, 'UTF-8') ?>
                    <?php else: ?>
                        <?= htmlspecialchars(t('user_card.rejected_mail_failed'), ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </p>
            <?php endif; ?>

            <section class="card-block mb-lg" aria-label="<?= htmlspecialchars(t('user_card.account_data_aria'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="meta-grid">
                    <div class="meta-item">
                        <div class="meta-label"><?= htmlspecialchars(t('user_card.full_name'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="meta-value font-bold"><?= htmlspecialchars($user->fullName(), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label"><?= htmlspecialchars(t('user_card.email'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="meta-value font-mono"><?= htmlspecialchars($user->email, ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label"><?= htmlspecialchars(t('user_card.system_role'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="meta-value">
                            <span class="<?= $user->isAdmin() ? 'badge-red' : 'badge-blue' ?> font-bold"><?= htmlspecialchars($user->roleName, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label"><?= htmlspecialchars(t('user_card.requested_role'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="meta-value"><?= htmlspecialchars($user->requestedRole ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label"><?= htmlspecialchars(t('user_card.company_name'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="meta-value"><?= htmlspecialchars($user->companyName ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label"><?= htmlspecialchars(t('user_card.phone'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="meta-value font-mono"><?= htmlspecialchars($user->phone ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label"><?= htmlspecialchars(t('user_card.region'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="meta-value"><?= htmlspecialchars($user->baseLocation ?? '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <div class="meta-item">
                        <div class="meta-label"><?= htmlspecialchars(t('user_card.created_at'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div class="meta-value"><?= htmlspecialchars(substr($user->createdAt, 0, 10) ?: '—', ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>
            </section>

            <section
                class="card-block mt-lg"
                id="user-card-app"
                data-user-id="<?= $user->id ?>"
                data-user-name="<?= htmlspecialchars($user->fullName(), ENT_QUOTES, 'UTF-8') ?>"
                data-user-email="<?= htmlspecialchars($user->email, ENT_QUOTES, 'UTF-8') ?>"
                data-is-blocked="<?= $isBlocked ? '1' : '0' ?>"
                data-is-self="<?= $isSelf ? '1' : '0' ?>"
                data-csrf-token="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>"
                data-i18n="<?= jsTranslations([
                    'block' => 'users_js.block',
                    'unblock' => 'users_js.unblock',
                    'blockAccountAria' => 'users_js.block_account_aria',
                    'unblockAccountAria' => 'users_js.unblock_account_aria',
                    'delete' => 'users_js.delete',
                    'deleteAccountAria' => 'users_js.delete_account_aria',
                    'dialogOpenFailed' => 'users_js.dialog_open_failed',
                    'noCandidates' => 'users_js.no_candidates',
                    'dialogText' => 'users_js.dialog_text',
                    'cannotBlockSelf' => 'users_js.cannot_block_self',
                    'blockFailed' => 'users_js.block_failed',
                    'blockedSuccess' => 'users_js.blocked_success',
                    'unblockedSuccess' => 'users_js.unblocked_success',
                    'deletedSuccess' => 'users_js.deleted_success',
                    'deleteFailed' => 'users_js.delete_failed',
                    'confirmDelete' => 'users_js.confirm_delete',
                    'invalidTarget' => 'users_js.invalid_target',
                    'cannotDeleteSelf' => 'users_js.cannot_delete_self',
                    'loadFailed' => 'users_js.load_failed',
                ]) ?>"
                aria-labelledby="user-card-actions-heading"
            >
                <h2 id="user-card-actions-heading"><i class="fa-solid fa-user-shield text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.actions_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="text-xs text-muted mb-md">
                    <?= htmlspecialchars(t('user_card.actions_hint'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <p id="user-card-action-message" class="form-success" role="status" aria-live="polite" hidden></p>
                <?php if ($isSelf): ?>
                    <p class="text-muted text-sm"><?= htmlspecialchars(t('user_card.actions_self'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <div class="table-actions user-actions">
                        <?php if ($canManageBlock): ?>
                            <button
                                type="button"
                                class="btn-secondary btn-sm user-block-btn"
                                id="user-card-block"
                            >
                                <i class="fa-solid <?= $isBlocked ? 'fa-unlock' : 'fa-lock' ?>" aria-hidden="true"></i>
                                <span class="user-card-block-label"><?= htmlspecialchars($isBlocked ? t('users_js.unblock') : t('users_js.block'), ENT_QUOTES, 'UTF-8') ?></span>
                            </button>
                        <?php endif; ?>
                        <button
                            type="button"
                            class="btn-danger btn-sm user-delete-btn"
                            id="user-card-delete"
                        >
                            <i class="fa-solid fa-trash" aria-hidden="true"></i>
                            <?= htmlspecialchars(t('users_js.delete'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </div>
                <?php endif; ?>

                <dialog id="reassign-dialog" class="user-dialog" aria-labelledby="reassign-dialog-title">
                    <form id="reassign-form">
                        <h2 id="reassign-dialog-title"><?= htmlspecialchars(t('users.reassign_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <p id="reassign-dialog-text" class="text-sm text-muted mb-md"></p>
                        <div class="form-group">
                            <label for="reassign-target"><?= htmlspecialchars(t('users.reassign_target'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="reassign-target" class="form-select" required></select>
                        </div>
                        <p id="reassign-error" class="form-error" role="alert" hidden></p>
                        <div class="form-actions">
                            <button type="button" id="reassign-cancel" class="btn-secondary"><?= htmlspecialchars(t('users.cancel'), ENT_QUOTES, 'UTF-8') ?></button>
                            <button type="submit" id="reassign-submit" class="btn-primary"><?= htmlspecialchars(t('users.reassign_submit'), ENT_QUOTES, 'UTF-8') ?></button>
                        </div>
                    </form>
                </dialog>
            </section>

            <section class="card-block mt-lg" aria-labelledby="user-card-certificates-heading">
                <h2 id="user-card-certificates-heading"><i class="fa-solid fa-certificate text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.certificates_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                <p class="text-xs text-muted mb-md">
                    <?= htmlspecialchars(t('user_card.certificates_hint'), ENT_QUOTES, 'UTF-8') ?>
                </p>
                <?php if ($certificates === []): ?>
                    <p class="text-muted"><?= htmlspecialchars(t('user_card.certificates_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                <?php else: ?>
                    <div class="meta-grid mb-lg">
                        <?php foreach ($certificates as $certificate): ?>
                            <div class="meta-item">
                                <div class="flex-between">
                                    <span class="font-bold text-sm"><?= htmlspecialchars($certificate->typeName, ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php if ($certificate->isExpired()): ?>
                                        <span class="badge-red text-xs"><?= htmlspecialchars(t('profile.cert_expired'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php elseif ($certificate->validUntil === null): ?>
                                        <span class="badge-blue text-xs"><?= htmlspecialchars(t('profile.cert_permanent'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php else: ?>
                                        <span class="badge-green text-xs"><?= htmlspecialchars(t('profile.cert_valid'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-muted mt-xs"><?= htmlspecialchars($certificate->issuer, ENT_QUOTES, 'UTF-8') ?><?php if ($certificate->description !== null && $certificate->description !== ''): ?> • <?= htmlspecialchars($certificate->description, ENT_QUOTES, 'UTF-8') ?><?php endif; ?></div>
                                <div class="text-xs font-semibold mt-xs"><?= htmlspecialchars(t('profile.cert_number', ['number' => $certificate->certificateNumber]), ENT_QUOTES, 'UTF-8') ?></div>
                                <?php if ($certificate->validUntil !== null): ?>
                                    <div class="text-xs font-semibold mt-xs <?= $certificate->isExpired() ? 'text-red' : 'text-green' ?>">
                                        <i class="fa-solid fa-calendar-check" aria-hidden="true"></i>
                                        <?= htmlspecialchars(t('profile.cert_valid_until', ['date' => $certificate->validUntil]), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                <?php endif; ?>
                                <form action="/admin/users/<?= $user->id ?>/certificates/<?= $certificate->id ?>/delete" method="POST" class="mt-sm">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="btn-danger btn-sm">
                                        <i class="fa-solid fa-trash" aria-hidden="true"></i>
                                        <?= htmlspecialchars(t('user_card.certificate_delete'), ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form action="/admin/users/<?= $user->id ?>/certificates" method="POST">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                    <?php if (isset($errors['form'])): ?>
                        <p class="form-error" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="certificate-type-id"><?= htmlspecialchars(t('user_card.certificate_type_label'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select id="certificate-type-id" name="certificate_type_id" class="form-select" required>
                            <option value=""><?= htmlspecialchars(t('user_card.certificate_type_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php foreach ($certificateTypes as $type): ?>
                                <option value="<?= $type->id ?>" <?= $oldCertificateTypeId === (string) $type->id ? 'selected' : '' ?>><?= htmlspecialchars($type->name . ' — ' . $type->issuer, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['certificate_type_id'])): ?>
                            <span class="form-error" role="alert"><?= htmlspecialchars($errors['certificate_type_id'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="certificate-number"><?= htmlspecialchars(t('user_card.certificate_number_label'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="certificate-number" name="certificate_number" class="form-input" maxlength="80" value="<?= htmlspecialchars($oldCertificateNumber, ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['certificate_number'])): ?>
                            <span class="form-error" role="alert"><?= htmlspecialchars($errors['certificate_number'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="certificate-issued-on"><?= htmlspecialchars(t('user_card.certificate_issued_on_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="date" id="certificate-issued-on" name="issued_on" class="form-input" value="<?= htmlspecialchars($oldCertificateIssuedOn, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['issued_on'])): ?>
                                <span class="form-error" role="alert"><?= htmlspecialchars($errors['issued_on'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="certificate-valid-until"><?= htmlspecialchars(t('user_card.certificate_valid_until_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="date" id="certificate-valid-until" name="valid_until" class="form-input" value="<?= htmlspecialchars($oldCertificateValidUntil, ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['valid_until'])): ?>
                                <span class="form-error" role="alert"><?= htmlspecialchars($errors['valid_until'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <button type="submit" class="btn-primary">
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <?= htmlspecialchars(t('user_card.certificate_add'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </form>
            </section>

            <?php if ($user->accountStatus === \App\Model\AccountStatus::REJECTED): ?>
                <section class="card-block" aria-labelledby="rejection-reason-heading">
                    <h2 id="rejection-reason-heading"><i class="fa-solid fa-circle-xmark text-red" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.rejection_reason_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($user->rejectionReason !== null && $user->rejectionReason !== ''): ?>
                        <p class="mt-sm"><?= nl2br(htmlspecialchars($user->rejectionReason, ENT_QUOTES, 'UTF-8')) ?></p>
                    <?php else: ?>
                        <p class="text-muted mt-sm"><?= htmlspecialchars(t('user_card.rejection_reason_empty'), ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <?php if ($user->isPending()): ?>
                <section class="card-block mt-lg" aria-labelledby="activate-account-heading">
                    <h2 id="activate-account-heading"><i class="fa-solid fa-user-check text-green" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.activation_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="text-xs text-muted mb-md">
                        <?= htmlspecialchars(t('user_card.activation_hint'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <form action="/admin/users/<?= $user->id ?>/activate" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['form'])): ?>
                            <p class="form-error" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>

                        <div class="form-group">
                            <label for="activation-role"><?= htmlspecialchars(t('user_card.role_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="activation-role" name="role" class="form-select" required aria-describedby="<?= isset($errors['role']) ? 'activation-role-error' : '' ?>">
                                <option value="ADMIN" <?= $oldRole === 'ADMIN' ? 'selected' : '' ?>><?= htmlspecialchars(t('user_card.role_admin'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="TECHNICIAN" <?= $oldRole === 'TECHNICIAN' ? 'selected' : '' ?>><?= htmlspecialchars(t('user_card.role_technician'), ENT_QUOTES, 'UTF-8') ?></option>
                                <option value="REPORTER" <?= $oldRole === 'REPORTER' ? 'selected' : '' ?>><?= htmlspecialchars(t('user_card.role_reporter'), ENT_QUOTES, 'UTF-8') ?></option>
                            </select>
                            <?php if (isset($errors['role'])): ?>
                                <span id="activation-role-error" class="form-error" role="alert"><?= htmlspecialchars($errors['role'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>

                        <fieldset id="activation-company-fields" class="form-section mt-lg">
                            <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-building text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.company_legend'), ENT_QUOTES, 'UTF-8') ?></legend>
                            <div class="form-group">
                                <label for="activation-company-mode"><?= htmlspecialchars(t('user_card.company_mode_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select id="activation-company-mode" name="company_mode" class="form-select" aria-describedby="<?= isset($errors['company_mode']) ? 'activation-company-mode-error' : '' ?>">
                                    <option value="existing" <?= $oldCompanyMode === 'existing' ? 'selected' : '' ?>><?= htmlspecialchars(t('user_card.company_mode_existing'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <option value="new" <?= $oldCompanyMode === 'new' ? 'selected' : '' ?>><?= htmlspecialchars(t('user_card.company_mode_new'), ENT_QUOTES, 'UTF-8') ?></option>
                                </select>
                                <?php if (isset($errors['company_mode'])): ?>
                                    <span id="activation-company-mode-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_mode'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>

                            <div id="activation-existing-company" class="form-group">
                                <label for="activation-client-id"><?= htmlspecialchars(t('user_card.company_select_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                <select id="activation-client-id" name="client_id" class="form-select" aria-describedby="<?= isset($errors['client_id']) ? 'activation-client-id-error' : '' ?>">
                                    <option value=""><?= htmlspecialchars(t('user_card.company_select_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php foreach ($clients as $client): ?>
                                        <option value="<?= $client->id ?>" <?= $oldClientId === (string) $client->id ? 'selected' : '' ?>><?= htmlspecialchars($client->name . ' — ' . $client->city, ENT_QUOTES, 'UTF-8') ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?php if (isset($errors['client_id'])): ?>
                                    <span id="activation-client-id-error" class="form-error" role="alert"><?= htmlspecialchars($errors['client_id'], ENT_QUOTES, 'UTF-8') ?></span>
                                <?php endif; ?>
                            </div>

                            <div id="activation-new-company" class="mt-lg">
                                <p class="font-bold text-sm mb-md"><?= htmlspecialchars(t('user_card.new_company_heading'), ENT_QUOTES, 'UTF-8') ?></p>
                                <div class="form-group">
                                    <label for="activation-company-name"><?= htmlspecialchars(t('user_card.company_name_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <input type="text" id="activation-company-name" name="company_name" class="form-input" maxlength="150" value="<?= htmlspecialchars($oldCompanyName, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_name']) ? 'activation-company-name-error' : '' ?>">
                                    <?php if (isset($errors['company_name'])): ?>
                                        <span id="activation-company-name-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_name'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label for="activation-company-address"><?= htmlspecialchars(t('user_card.address_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <input type="text" id="activation-company-address" name="company_address" class="form-input" maxlength="200" value="<?= htmlspecialchars($oldCompanyAddress, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_address']) ? 'activation-company-address-error' : '' ?>">
                                    <?php if (isset($errors['company_address'])): ?>
                                        <span id="activation-company-address-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_address'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-group">
                                    <label for="activation-company-city"><?= htmlspecialchars(t('user_card.city_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                    <input type="text" id="activation-company-city" name="company_city" class="form-input" maxlength="100" value="<?= htmlspecialchars($oldCompanyCity, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_city']) ? 'activation-company-city-error' : '' ?>">
                                    <?php if (isset($errors['company_city'])): ?>
                                        <span id="activation-company-city-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_city'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="form-grid-2">
                                    <div class="form-group">
                                        <label for="activation-company-latitude"><?= htmlspecialchars(t('user_card.latitude_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                        <input type="number" id="activation-company-latitude" name="company_latitude" class="form-input" step="any" min="-90" max="90" value="<?= htmlspecialchars($oldCompanyLatitude, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_latitude']) ? 'activation-company-latitude-error' : '' ?>">
                                        <?php if (isset($errors['company_latitude'])): ?>
                                            <span id="activation-company-latitude-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_latitude'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="form-group">
                                        <label for="activation-company-longitude"><?= htmlspecialchars(t('user_card.longitude_label'), ENT_QUOTES, 'UTF-8') ?></label>
                                        <input type="number" id="activation-company-longitude" name="company_longitude" class="form-input" step="any" min="-180" max="180" value="<?= htmlspecialchars($oldCompanyLongitude, ENT_QUOTES, 'UTF-8') ?>" aria-describedby="<?= isset($errors['company_longitude']) ? 'activation-company-longitude-error' : '' ?>">
                                        <?php if (isset($errors['company_longitude'])): ?>
                                            <span id="activation-company-longitude-error" class="form-error" role="alert"><?= htmlspecialchars($errors['company_longitude'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <p class="text-xs text-muted"><?= htmlspecialchars(t('user_card.coordinates_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                        </fieldset>

                        <div class="form-actions mt-md">
                            <a href="/admin/users" class="btn-secondary"><?= htmlspecialchars(t('user_card.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-user-check" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.activate_submit'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>
                    </form>
                </section>

                <section class="card-block mt-lg" aria-labelledby="reject-account-heading">
                    <h2 id="reject-account-heading"><i class="fa-solid fa-user-xmark text-red" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.reject_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="text-xs text-muted mb-md">
                        <?= htmlspecialchars(t('user_card.reject_hint'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <form action="/admin/users/<?= $user->id ?>/reject" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['form'])): ?>
                            <p class="form-error" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="reason"><?= htmlspecialchars(t('user_card.reason_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <textarea id="reason" name="reason" class="form-textarea" rows="4" maxlength="500" required aria-describedby="reason-hint<?= isset($errors['reason']) ? ' reason-error' : '' ?>"><?= htmlspecialchars($oldReason, ENT_QUOTES, 'UTF-8') ?></textarea>
                            <span id="reason-hint" class="text-xs text-muted"><?= htmlspecialchars(t('user_card.reason_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php if (isset($errors['reason'])): ?>
                                <span id="reason-error" class="form-error" role="alert"><?= htmlspecialchars($errors['reason'], ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="form-actions mt-md">
                            <a href="/admin/users" class="btn-secondary"><?= htmlspecialchars(t('user_card.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                            <button type="submit" class="btn-primary">
                                <i class="fa-solid fa-user-xmark" aria-hidden="true"></i> <?= htmlspecialchars(t('user_card.reject_submit'), ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        </div>
                    </form>
                </section>
            <?php endif; ?>
        </div>
        <script src="/js/account-activation.js" defer></script>
        <script src="/js/user-card.js" defer></script>
