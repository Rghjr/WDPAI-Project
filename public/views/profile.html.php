<?php

declare(strict_types=1);
?>
        <div class="flex-between flex-wrap gap-sm mb-lg">
            <a href="/" class="btn-secondary btn-sm">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= htmlspecialchars(t('profile.back'), ENT_QUOTES, 'UTF-8') ?>
            </a>
            <div class="flex-row flex-wrap gap-sm">
                <button type="button" class="btn-secondary btn-sm" onclick="window.print()">
                    <i class="fa-solid fa-id-badge" aria-hidden="true"></i> <?= htmlspecialchars(t('profile.print'), ENT_QUOTES, 'UTF-8') ?>
                </button>
                <a href="/login" class="btn-primary btn-sm">
                    <i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> <?= htmlspecialchars(t('nav.logout'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </div>

        <div class="detail-layout">

            <div class="detail-main">

                <?php
                $employeeId = $user?->employeeCode ?? 'TECH-000';
                $name = $user?->fullName() ?? t('dashboard.default_user');
                $roleTitle = match ($user?->roleName) {
                    'ADMIN' => t('profile.role_admin'),
                    'TECHNICIAN' => t('profile.role_technician'),
                    'REPORTER' => t('profile.role_reporter'),
                    default => '—',
                };
                $roleCaption = match ($user?->roleName) {
                    'ADMIN' => t('profile.role_caption_admin'),
                    'TECHNICIAN' => t('profile.role_caption_technician'),
                    'REPORTER' => t('profile.role_caption_reporter'),
                    default => '—',
                };
                $email = $user?->email ?? '—';
                $phone = $user?->phone ?? '—';
                $baseLocation = $user?->baseLocation ?? '—';
                $hireDate = $user !== null ? (substr($user->createdAt, 0, 10) ?: '—') : '—';
                $completedTicketsCount = $user?->completedTicketsCount ?? 0;
                $openTicketsCount = $user?->openTicketsCount ?? 0;
                $isTechnician = $user?->isTechnician() ?? false;
                $errors = $errors ?? [];
                $oldBaseLatitude = $oldBaseLatitude ?? '';
                $oldBaseLongitude = $oldBaseLongitude ?? '';
                $baseSaved = $baseSaved ?? false;
                $formatCoordinate = static fn (?float $value): string => $value === null
                    ? ''
                    : rtrim(rtrim(number_format($value, 6, '.', ''), '0'), '.');
                $baseLatitudeInput = $oldBaseLatitude !== ''
                    ? $oldBaseLatitude
                    : $formatCoordinate($user?->baseLatitude);
                $baseLongitudeInput = $oldBaseLongitude !== ''
                    ? $oldBaseLongitude
                    : $formatCoordinate($user?->baseLongitude);
                ?>
                <article class="card-block">
                    <div class="flex-between flex-wrap gap-sm mb-md">
                        <div class="flex-row">
                            <div class="avatar-circle avatar-circle--lg">
                                <i class="fa-solid fa-user-gear"></i>
                            </div>
                            <div>
                                <span class="task-id"><?= htmlspecialchars(t('profile.badge_id', ['id' => $employeeId]), ENT_QUOTES, 'UTF-8') ?></span>
                                <h1 class="text-xl font-extrabold"><?= htmlspecialchars($name) ?></h1>
                                <p class="text-xs text-muted font-semibold"><?= htmlspecialchars($roleTitle) ?></p>
                            </div>
                        </div>
                        <div>
                            <span class="badge-blue font-bold"><i class="fa-solid fa-circle-check"></i> <?= htmlspecialchars(t('profile.status_active'), ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('profile.email_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value font-mono"><?= htmlspecialchars($email) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('profile.phone_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value font-bold text-blue"><?= htmlspecialchars($phone) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('profile.base_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars($baseLocation) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('profile.since_label'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars($hireDate) ?></div>
                        </div>
                    </div>
                </article>

                <?php if ($isTechnician): ?>
                <section class="card-block">
                    <h2><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= htmlspecialchars(t('profile.base_section_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <?php if ($baseSaved): ?>
                        <p class="text-green" role="status">
                            <?= htmlspecialchars(t('profile.base_saved'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                    <?php if (!empty($errors['form'])): ?>
                        <p class="text-red" role="alert"><?= htmlspecialchars((string) $errors['form']) ?></p>
                    <?php endif; ?>
                    <p class="text-xs text-muted mb-md">
                        <?= htmlspecialchars(t('profile.base_hint'), ENT_QUOTES, 'UTF-8') ?>
                    </p>
                    <form action="/profile/base-coordinates" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="form-group">
                            <label for="base_latitude"><?= htmlspecialchars(t('profile.latitude_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input
                                type="text"
                                id="base_latitude"
                                name="base_latitude"
                                class="form-input"
                                inputmode="decimal"
                                placeholder="<?= htmlspecialchars(t('profile.latitude_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                value="<?= htmlspecialchars($baseLatitudeInput, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <?php if (!empty($errors['latitude'])): ?>
                                <p class="text-red" role="alert"><?= htmlspecialchars((string) $errors['latitude']) ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="base_longitude"><?= htmlspecialchars(t('profile.longitude_label'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input
                                type="text"
                                id="base_longitude"
                                name="base_longitude"
                                class="form-input"
                                inputmode="decimal"
                                placeholder="<?= htmlspecialchars(t('profile.longitude_placeholder'), ENT_QUOTES, 'UTF-8') ?>"
                                value="<?= htmlspecialchars($baseLongitudeInput, ENT_QUOTES, 'UTF-8') ?>"
                                required
                            >
                            <?php if (!empty($errors['longitude'])): ?>
                                <p class="text-red" role="alert"><?= htmlspecialchars((string) $errors['longitude']) ?></p>
                            <?php endif; ?>
                        </div>
                        <p class="text-muted text-xs mb-md">
                            <?= htmlspecialchars(t('profile.coordinates_range'), ENT_QUOTES, 'UTF-8') ?>
                        </p>
                        <button type="submit" class="btn-primary">
                            <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= htmlspecialchars(t('profile.base_submit'), ENT_QUOTES, 'UTF-8') ?>
                        </button>
                    </form>
                </section>
                <?php endif; ?>

                <section class="card-block">
                    <h2><i class="fa-solid fa-certificate" aria-hidden="true"></i> <?= htmlspecialchars(t('profile.certs_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <p class="text-xs text-muted mb-md">
                        <?= htmlspecialchars(t('profile.certs_subtitle'), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="flex-between">
                                <span class="font-bold text-sm"><?= htmlspecialchars(t('profile.cert_sep_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge-green text-xs"><?= htmlspecialchars(t('profile.cert_valid'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="text-xs text-muted mt-xs"><?= htmlspecialchars(t('profile.cert_sep_desc'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="text-xs font-semibold mt-xs text-green"><i class="fa-solid fa-calendar-check"></i> <?= htmlspecialchars(t('profile.cert_valid_until', ['date' => '2028-06-15']), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>

                        <div class="meta-item">
                            <div class="flex-between">
                                <span class="font-bold text-sm"><?= htmlspecialchars(t('profile.cert_udt_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge-green text-xs"><?= htmlspecialchars(t('profile.cert_valid'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="text-xs text-muted mt-xs"><?= htmlspecialchars(t('profile.cert_udt_desc'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="text-xs font-semibold mt-xs text-green"><i class="fa-solid fa-calendar-check"></i> <?= htmlspecialchars(t('profile.cert_valid_until', ['date' => '2029-01-20']), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>

                        <div class="meta-item">
                            <div class="flex-between">
                                <span class="font-bold text-sm"><?= htmlspecialchars(t('profile.cert_irata_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge-green text-xs"><?= htmlspecialchars(t('profile.cert_valid'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="text-xs text-muted mt-xs"><?= htmlspecialchars(t('profile.cert_irata_desc'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="text-xs font-semibold mt-xs text-green"><i class="fa-solid fa-calendar-check"></i> <?= htmlspecialchars(t('profile.cert_valid_until', ['date' => '2027-11-04']), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>

                        <div class="meta-item">
                            <div class="flex-between">
                                <span class="font-bold text-sm"><?= htmlspecialchars(t('profile.cert_ai_title'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge-blue text-xs"><?= htmlspecialchars(t('profile.cert_b2b'), ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="text-xs text-muted mt-xs"><?= htmlspecialchars(t('profile.cert_ai_desc'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="text-xs font-semibold mt-xs text-blue"><i class="fa-solid fa-brain"></i> <?= htmlspecialchars(t('profile.cert_permanent'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                </section>

            </div>

            <aside class="detail-sidebar">

                <div class="card-block mb-lg">
                    <h2><i class="fa-solid fa-chart-pie text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('profile.kpi_title'), ENT_QUOTES, 'UTF-8') ?></h2>

                    <div class="telemetry-box mt-md">
                        <div class="telemetry-item">
                            <span class="telemetry-label"><?= htmlspecialchars(t('profile.kpi_completed'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="telemetry-val text-green font-bold"><?= $completedTicketsCount ?></span>
                        </div>
                        <div class="telemetry-item">
                            <span class="telemetry-label"><?= htmlspecialchars(t('profile.kpi_open'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="telemetry-val text-blue font-bold"><?= $openTicketsCount ?></span>
                        </div>
                        <div class="telemetry-item">
                            <span class="telemetry-label"><?= htmlspecialchars(t('profile.kpi_role'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="telemetry-val"><?= htmlspecialchars($roleCaption) ?></span>
                        </div>
                    </div>
                </div>

                <div class="card-block mb-lg">
                    <h2><i class="fa-solid fa-bell" aria-hidden="true"></i> <?= htmlspecialchars(t('profile.notifications_title'), ENT_QUOTES, 'UTF-8') ?></h2>

                    <div class="mt-md flex-col gap-md">
                        <label class="flex-row text-sm cursor-pointer">
                            <input type="checkbox" checked>
                            <span><?= htmlspecialchars(t('profile.notify_sms'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <label class="flex-row text-sm cursor-pointer">
                            <input type="checkbox" checked>
                            <span><?= htmlspecialchars(t('profile.notify_morning'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <label class="flex-row text-sm cursor-pointer">
                            <input type="checkbox" checked>
                            <span><?= htmlspecialchars(t('profile.notify_ai'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <label class="flex-row text-sm cursor-pointer">
                            <input type="checkbox" checked>
                            <span><?= htmlspecialchars(t('profile.notify_udt'), ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                    </div>
                </div>

                <div class="card-block">
                    <h2><i class="fa-solid fa-shield" aria-hidden="true"></i> <?= htmlspecialchars(t('profile.session_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <div class="text-xs text-muted mt-sm flex-col gap-xs">
                        <div><i class="fa-solid fa-network-wired"></i> <?= htmlspecialchars(t('profile.session_ip'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div><i class="fa-solid fa-clock"></i> <?= htmlspecialchars(t('profile.session_login'), ENT_QUOTES, 'UTF-8') ?></div>
                        <div><i class="fa-solid fa-fingerprint"></i> <?= htmlspecialchars(t('profile.session_php'), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>

            </aside>

        </div>
