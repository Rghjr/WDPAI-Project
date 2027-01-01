<?php

declare(strict_types=1);
?>
        <div class="form-card">
            <header class="form-header">
                <h1>
                    <i class="fa-solid fa-triangle-exclamation text-red" aria-hidden="true"></i>
                    <?= htmlspecialchars($pageTitle) ?>
                </h1>
                <p>
                    <?= htmlspecialchars(t('add_ticket.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                    <strong>Ollama Smart Diagnosis AI</strong>.
                </p>
            </header>

            <form action="/tickets/add" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <?php if (isset($errors['form'])): ?>
                    <p role="alert" class="form-error"><?= htmlspecialchars($errors['form']) ?></p>
                <?php endif; ?>

                <div class="form-group">
                    <label for="asset_id"><?= htmlspecialchars(t('add_ticket.asset_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="asset_id" name="asset_id" class="form-select" required>
                        <option value=""><?= htmlspecialchars(t('add_ticket.asset_placeholder'), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php foreach ($assets as $asset): ?>
                            <option value="<?= $asset->id ?>" <?= ($old['asset_id'] ?? '') === (string) $asset->id ? 'selected' : '' ?>>
                                #<?= $asset->id ?> – <?= htmlspecialchars($asset->name) ?> (<?= htmlspecialchars($asset->clientName) ?> • S/N: <?= htmlspecialchars($asset->serialNumber) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['asset_id'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['asset_id']) ?></span>
                    <?php endif; ?>
                    <span class="form-hint"><?= htmlspecialchars(t('add_ticket.asset_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <div class="form-group">
                    <label for="priority"><?= htmlspecialchars(t('add_ticket.priority_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <select id="priority" name="priority" class="form-select" required>
                        <option value="CRITICAL" <?= ($old['priority'] ?? 'MEDIUM') === 'CRITICAL' ? 'selected' : '' ?>><?= htmlspecialchars(t('add_ticket.priority_critical'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="HIGH" <?= ($old['priority'] ?? 'MEDIUM') === 'HIGH' ? 'selected' : '' ?>><?= htmlspecialchars(t('add_ticket.priority_high'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="MEDIUM" <?= ($old['priority'] ?? 'MEDIUM') === 'MEDIUM' ? 'selected' : '' ?>><?= htmlspecialchars(t('add_ticket.priority_medium'), ENT_QUOTES, 'UTF-8') ?></option>
                        <option value="LOW" <?= ($old['priority'] ?? 'MEDIUM') === 'LOW' ? 'selected' : '' ?>><?= htmlspecialchars(t('add_ticket.priority_low'), ENT_QUOTES, 'UTF-8') ?></option>
                    </select>
                    <?php if (isset($errors['priority'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['priority']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="title"><?= htmlspecialchars(t('add_ticket.title_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="text" id="title" name="title" class="form-input" maxlength="120" value="<?= htmlspecialchars($old['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="<?= htmlspecialchars(t('add_ticket.title_placeholder'), ENT_QUOTES, 'UTF-8') ?>" required>
                    <?php if (isset($errors['title'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['title']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="description"><?= htmlspecialchars(t('add_ticket.description_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <textarea id="description" name="description" class="form-textarea" rows="5" placeholder="<?= htmlspecialchars(t('add_ticket.description_placeholder'), ENT_QUOTES, 'UTF-8') ?>" required><?= htmlspecialchars($old['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?php if (isset($errors['description'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['description']) ?></span>
                    <?php endif; ?>
                    <span class="form-hint">
                        <i class="fa-solid fa-brain text-ai"></i>
                        <?= htmlspecialchars(t('add_ticket.description_hint'), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>

                <div class="form-group">
                    <label for="photos"><?= htmlspecialchars(t('add_ticket.photos_label'), ENT_QUOTES, 'UTF-8') ?></label>
                    <input type="file" id="photos" name="photos[]" class="form-input" accept="image/jpeg,image/png" multiple>
                    <span class="form-hint"><?= htmlspecialchars(t('add_ticket.photos_hint'), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (isset($errors['photos'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['photos']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <a href="/tickets" class="btn-secondary"><?= htmlspecialchars(t('add_ticket.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                    <button type="submit" class="btn-ai">
                        <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> <?= htmlspecialchars(t('add_ticket.submit'), ENT_QUOTES, 'UTF-8') ?>
                    </button>
                </div>
            </form>
        </div>
