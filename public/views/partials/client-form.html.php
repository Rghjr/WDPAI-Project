<?php

declare(strict_types=1);

$formAction = $formAction ?? '/clients/add';
$formIconClass = $formIconClass ?? 'fa-circle-plus';
$formSubtitle = $formSubtitle ?? t('client_form.add_subtitle');
$submitLabel = $submitLabel ?? t('client_form.add_submit');
?>
        <div class="form-card">
            <header class="form-header">
                <div class="form-header__top flex-between mb-sm">
                    <a href="/clients" class="btn-secondary btn-sm"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= htmlspecialchars(t('client_form.back'), ENT_QUOTES, 'UTF-8') ?></a>
                    <span class="meta-pill"><i class="fa-solid fa-building" aria-hidden="true"></i> <?= htmlspecialchars(t('client_form.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <h1><i class="fa-solid <?= htmlspecialchars($formIconClass, ENT_QUOTES, 'UTF-8') ?> text-blue" aria-hidden="true"></i> <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <p><?= htmlspecialchars($formSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
            </header>
            <form action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <?php if (isset($errors['form'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

                <fieldset class="form-section">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-tag text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('client_form.company_section'), ENT_QUOTES, 'UTF-8') ?></legend>
                    <div class="form-group">
                        <label for="name"><?= htmlspecialchars(t('client_form.name'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="name" name="name" class="form-input" maxlength="150" value="<?= htmlspecialchars($old['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['name'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="address"><?= htmlspecialchars(t('client_form.address'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="address" name="address" class="form-input" maxlength="200" value="<?= htmlspecialchars($old['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['address'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['address'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="city"><?= htmlspecialchars(t('client_form.city'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="city" name="city" class="form-input" maxlength="100" value="<?= htmlspecialchars($old['city'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['city'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['city'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </div>
                </fieldset>

                <fieldset class="form-section mt-lg">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-location-dot text-red" aria-hidden="true"></i> <?= htmlspecialchars(t('client_form.coordinates_section'), ENT_QUOTES, 'UTF-8') ?></legend>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="latitude"><?= htmlspecialchars(t('client_form.latitude'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="latitude" name="latitude" class="form-input" step="any" min="-90" max="90" value="<?= htmlspecialchars($old['latitude'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                            <?php if (isset($errors['latitude'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['latitude'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="longitude"><?= htmlspecialchars(t('client_form.longitude'), ENT_QUOTES, 'UTF-8') ?></label>
                            <input type="number" id="longitude" name="longitude" class="form-input" step="any" min="-180" max="180" value="<?= htmlspecialchars($old['longitude'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                            <?php if (isset($errors['longitude'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['longitude'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                        </div>
                    </div>
                    <p class="text-xs text-muted"><?= htmlspecialchars(t('client_form.coordinates_hint'), ENT_QUOTES, 'UTF-8') ?></p>
                </fieldset>

                <div class="form-actions mt-xl">
                    <a href="/clients" class="btn-secondary"><i class="fa-solid fa-xmark" aria-hidden="true"></i> <?= htmlspecialchars(t('client_form.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= htmlspecialchars($submitLabel, ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </div>
