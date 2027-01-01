<?php

declare(strict_types=1);
?>
        <div class="form-card">
            <header class="form-header">
                <div class="flex-between mb-sm">
                    <a href="/assets/<?= $asset->id ?>" class="btn-secondary btn-sm"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= htmlspecialchars(t('review_asset.back'), ENT_QUOTES, 'UTF-8') ?></a>
                    <span class="<?= $asset->approvalStatus->badgeClass() ?>"><i class="fa-solid <?= $asset->approvalStatus->iconClass() ?>" aria-hidden="true"></i> <?= htmlspecialchars(t('asset_approval.' . strtolower($asset->approvalStatus->value)), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <h1><i class="fa-solid fa-clipboard-check text-blue" aria-hidden="true"></i> <?= htmlspecialchars($pageTitle) ?></h1>
                <p><?= htmlspecialchars(t('review_asset.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </header>
            <form action="/assets/<?= $asset->id ?>/review" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <?php if (isset($errors['form'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['form']) ?></p><?php endif; ?>

                <fieldset class="form-section">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-tag text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('add_asset.section_identity'), ENT_QUOTES, 'UTF-8') ?></legend>
                    <div class="form-group">
                        <label for="name"><?= htmlspecialchars(t('add_asset.name'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="name" name="name" class="form-input" maxlength="150" value="<?= htmlspecialchars($old['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['name'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['name']) ?></span><?php endif; ?>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="serial_number"><?= htmlspecialchars(t('add_asset.serial'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" id="serial_number" name="serial_number" class="form-input font-mono" maxlength="64" value="<?= htmlspecialchars($old['serial_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                            <?php if (isset($errors['serial_number'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['serial_number']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="status"><?= htmlspecialchars(t('review_asset.status'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="status" name="status" class="form-select" required>
                                <?php foreach ($statuses as $status): ?><option value="<?= htmlspecialchars($status->value) ?>" <?= ($old['status'] ?? 'OPERATIONAL') === $status->value ? 'selected' : '' ?>><?= htmlspecialchars(t('asset_status.' . strtolower($status->value)), ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['status'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['status']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="manufacturer"><?= htmlspecialchars(t('add_asset.manufacturer'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" id="manufacturer" name="manufacturer" class="form-input" maxlength="120" value="<?= htmlspecialchars($old['manufacturer'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['manufacturer'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['manufacturer']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="model"><?= htmlspecialchars(t('add_asset.model'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" id="model" name="model" class="form-input" maxlength="120" value="<?= htmlspecialchars($old['model'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['model'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['model']) ?></span><?php endif; ?>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section mt-lg">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-location-dot text-red" aria-hidden="true"></i> <?= htmlspecialchars(t('add_asset.section_assignment'), ENT_QUOTES, 'UTF-8') ?></legend>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="client_id"><?= htmlspecialchars(t('add_asset.client'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="client_id" name="client_id" class="form-select" required>
                                <option value=""><?= htmlspecialchars(t('add_asset.client_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                                <?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>" <?= ($old['client_id'] ?? '') === (string) $client['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $client['name']) ?> — <?= htmlspecialchars((string) $client['city']) ?></option><?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['client_id'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['client_id']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="category_id"><?= htmlspecialchars(t('add_asset.category'), ENT_QUOTES, 'UTF-8') ?></label>
                            <select id="category_id" name="category_id" class="form-select" required>
                                <option value=""><?= htmlspecialchars(t('add_asset.category_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                                <?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= ($old['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $category['name']) ?></option><?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category_id'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['category_id']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="location_details"><?= htmlspecialchars(t('add_asset.location'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="location_details" name="location_details" class="form-input" maxlength="255" value="<?= htmlspecialchars($old['location_details'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['location_details'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['location_details']) ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="assigned_technician_id"><?= htmlspecialchars(t('add_asset.technician'), ENT_QUOTES, 'UTF-8') ?></label>
                        <select id="assigned_technician_id" name="assigned_technician_id" class="form-select">
                            <option value=""><?= htmlspecialchars(t('add_asset.technician_none'), ENT_QUOTES, 'UTF-8') ?></option>
                            <?php foreach ($technicians as $technician): ?><option value="<?= (int) $technician['id'] ?>" <?= ($old['assigned_technician_id'] ?? '') === (string) $technician['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $technician['name']) ?></option><?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['assigned_technician_id'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['assigned_technician_id']) ?></span><?php endif; ?>
                    </div>
                </fieldset>

                <fieldset class="form-section mt-lg">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-shield-halved text-amber" aria-hidden="true"></i> <?= htmlspecialchars(t('add_asset.section_technical'), ENT_QUOTES, 'UTF-8') ?></legend>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="production_year"><?= htmlspecialchars(t('add_asset.production_year'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="production_year" name="production_year" class="form-input" min="1950" max="2100" value="<?= htmlspecialchars($old['production_year'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['production_year'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['production_year']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="udt_number"><?= htmlspecialchars(t('add_asset.udt_number'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="text" id="udt_number" name="udt_number" class="form-input font-mono" maxlength="64" value="<?= htmlspecialchars($old['udt_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['udt_number'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['udt_number']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="next_inspection_at"><?= htmlspecialchars(t('add_asset.next_inspection'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="date" id="next_inspection_at" name="next_inspection_at" class="form-input" value="<?= htmlspecialchars($old['next_inspection_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['next_inspection_at'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['next_inspection_at']) ?></span><?php endif; ?>
                    </div>
                </fieldset>

                <div class="form-actions mt-xl">
                    <a href="/assets/<?= $asset->id ?>" class="btn-secondary"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= htmlspecialchars(t('add_asset.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                    <button type="submit" name="decision" value="reject" class="btn-secondary" formnovalidate>
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i> <?= htmlspecialchars(t('review_asset.reject'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" name="decision" value="save" class="btn-secondary">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= htmlspecialchars(t('review_asset.save'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                    <button type="submit" name="decision" value="approve" class="btn-primary">
                        <i class="fa-solid fa-check" aria-hidden="true"></i> <?= htmlspecialchars(t('review_asset.approve'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </form>
        </div>
