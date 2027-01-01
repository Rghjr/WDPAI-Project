<?php

declare(strict_types=1);

$assetId = $asset->id;
$isInspectionSoon = $asset->isInspectionSoon();
?>
        <div class="asset-context-bar mb-md">
            <div class="flex-row gap-xs text-xs text-muted">
                <a href="/assets" class="text-muted hover-underline"><?= htmlspecialchars(t('asset_detail.back'), ENT_QUOTES, 'UTF-8') ?></a>
                <span class="text-dim">/</span>
                <span class="text-muted"><?= htmlspecialchars($asset->categoryName) ?></span>
                <span class="text-dim">/</span>
                <span class="font-mono bg-card px-xs py-0.5 rounded text-main font-semibold">SN: <?= htmlspecialchars($asset->serialNumber) ?></span>
            </div>
            <div class="flex-row gap-xs font-mono text-xs">
                <span class="text-muted"><?= htmlspecialchars(t('assets.passport'), ENT_QUOTES, 'UTF-8') ?>:</span>
                <span class="font-bold text-main">#<?= $assetId ?></span>
            </div>
        </div>

        <header class="card-block mb-lg">
            <div class="flex-between flex-wrap gap-md">
                <div>
                    <div class="flex-row flex-wrap gap-sm mb-xs">
                        <h1 class="text-xl font-extrabold text-main">
                            <?= htmlspecialchars($asset->name) ?>
                        </h1>
                        <?php if ($asset->model !== null && $asset->model !== ''): ?>
                            <span class="text-muted text-sm font-normal">• <?= htmlspecialchars($asset->model) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="flex-row flex-wrap gap-xs">
                        <span class="<?= $asset->status->badgeClass() ?>"><i class="fa-solid <?= $asset->status->iconClass() ?>"></i> <?= htmlspecialchars(t('asset_status.' . strtolower($asset->status->value)), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="<?= $asset->approvalStatus->badgeClass() ?>"><i class="fa-solid <?= $asset->approvalStatus->iconClass() ?>"></i> <?= htmlspecialchars(t('asset_approval.' . strtolower($asset->approvalStatus->value)), ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="meta-pill text-xs">
                            <i class="fa-solid fa-tag"></i> <?= htmlspecialchars(t('asset_detail.category_pill', ['name' => $asset->categoryName]), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="meta-pill text-xs">
                            <i class="fa-solid fa-location-dot text-red"></i> <?= htmlspecialchars($asset->clientName) ?> (<?= htmlspecialchars($asset->clientCity) ?>)
                        </span>
                    </div>
                </div>

                <div class="flex-row flex-wrap gap-sm">
                    <button type="button" class="btn-secondary btn-sm" onclick="window.print()">
                        <i class="fa-solid fa-file-pdf"></i> <?= htmlspecialchars(t('asset_detail.print'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <?php if (($_SESSION['role'] ?? '') === 'ADMIN' && $asset->approvalStatus === \App\Model\AssetApprovalStatus::PENDING): ?>
                        <a href="/assets/<?= $asset->id ?>/review" class="btn-primary btn-sm">
                            <i class="fa-solid fa-clipboard-check"></i> <?= htmlspecialchars(t('asset_detail.review'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($asset->approvalStatus === \App\Model\AssetApprovalStatus::APPROVED): ?>
                        <a href="/tickets/add" class="btn-primary btn-sm">
                            <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars(t('asset_detail.new_ticket'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <div class="detail-layout">
            <div class="detail-main">
                <article class="card-block">
                    <div class="flex-between mb-md">
                        <h2><i class="fa-solid fa-sliders text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('asset_detail.dtr_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <span class="meta-pill text-xs"><?= htmlspecialchars(t('asset_detail.passport_number', ['id' => $assetId]), ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.manufacturer'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value font-bold"><?= htmlspecialchars($asset->manufacturer ?? t('assets.no_data'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.model'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars($asset->model ?? t('assets.no_data'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.production_year'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars($asset->productionYear !== null ? (string) $asset->productionYear : t('assets.no_data'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.operating_hours'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value text-blue font-bold font-mono"><?= number_format((float) $asset->operatingHours, 0, ',', ' ') ?> h</div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.client_address'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars($asset->clientAddress) ?>, <?= htmlspecialchars($asset->clientCity) ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.location'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value text-xs text-muted"><i class="fa-solid fa-location-dot text-red"></i> <?= htmlspecialchars($asset->locationDetails ?? t('assets.no_data'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                </article>

                <section class="card-block">
                    <div class="flex-between mb-md">
                        <h2><i class="fa-solid fa-shield-halved text-amber" aria-hidden="true"></i> <?= htmlspecialchars(t('asset_detail.udt_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                        <?php if (($_SESSION['role'] ?? '') !== 'REPORTER'): ?>
                        <a href="/schedule?tab=udt" class="btn-secondary btn-sm">
                            <i class="fa-solid fa-calendar-check"></i> <?= htmlspecialchars(t('asset_detail.udt_schedule'), ENT_QUOTES, 'UTF-8') ?>
                        </a>
                        <?php endif; ?>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.udt_number'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value font-mono font-bold"><?= htmlspecialchars($asset->udtNumber ?? t('asset_detail.udt_not_applicable'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.last_inspection'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value"><?= htmlspecialchars($asset->lastInspectionAt ?? t('assets.no_data'), ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.next_inspection'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value font-bold <?= $isInspectionSoon ? 'text-red' : 'text-green' ?>">
                                <i class="fa-solid fa-calendar-day"></i> <?= htmlspecialchars($asset->nextInspectionAt ?? t('asset_detail.no_due_date'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                        <div class="meta-item">
                            <div class="meta-label"><?= htmlspecialchars(t('asset_detail.udt_decision'), ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="meta-value text-green font-bold">
                                <?= $asset->udtValidUntil !== null ? htmlspecialchars(t('asset_detail.udt_valid_until', ['date' => $asset->udtValidUntil]), ENT_QUOTES, 'UTF-8') : htmlspecialchars(t('asset_detail.udt_not_applicable_short'), ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <aside class="detail-sidebar">
                <div class="card-block mb-lg">
                    <h2><i class="fa-solid fa-user-gear text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('asset_detail.technician_title'), ENT_QUOTES, 'UTF-8') ?></h2>
                    <div class="asset-meta-list">
                        <div class="flex-between">
                            <span class="text-muted"><?= htmlspecialchars(t('asset_detail.technician_lead'), ENT_QUOTES, 'UTF-8') ?></span>
                            <strong><?= htmlspecialchars($asset->technicianName) ?></strong>
                        </div>
                        <?php if ($asset->technicianCode !== null): ?>
                            <div class="flex-between">
                                <span class="text-muted"><?= htmlspecialchars(t('asset_detail.employee_code'), ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="font-mono"><?= htmlspecialchars($asset->technicianCode) ?></span>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php if ($asset->activeTicketId !== null): ?>
                        <div class="mt-md pt-md border-top">
                            <a href="/tickets/<?= $asset->activeTicketId ?>" class="btn-primary btn-full">
                                <i class="fa-solid fa-wrench" aria-hidden="true"></i> <?= htmlspecialchars(t('asset_detail.active_ticket', ['id' => $asset->activeTicketId]), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
