<?php

declare(strict_types=1);
?>
        <div class="form-card">
            <header class="form-header">
                <div class="form-header__top flex-between mb-sm">
                    <a href="/categories" class="btn-secondary btn-sm"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> <?= htmlspecialchars(t('category_form.back'), ENT_QUOTES, 'UTF-8') ?></a>
                    <span class="meta-pill"><i class="fa-solid fa-tags" aria-hidden="true"></i> <?= htmlspecialchars(t('category_form.badge'), ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <h1><i class="fa-solid fa-circle-plus text-blue" aria-hidden="true"></i> <?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <p><?= htmlspecialchars(t('category_form.subtitle'), ENT_QUOTES, 'UTF-8') ?></p>
            </header>
            <form action="/categories/add" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <?php if (isset($errors['form'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['form'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>

                <fieldset class="form-section">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-tag text-blue" aria-hidden="true"></i> <?= htmlspecialchars(t('category_form.section'), ENT_QUOTES, 'UTF-8') ?></legend>
                    <div class="form-group">
                        <label for="name"><?= htmlspecialchars(t('category_form.name'), ENT_QUOTES, 'UTF-8') ?></label>
                        <input type="text" id="name" name="name" class="form-input" maxlength="100" value="<?= htmlspecialchars($old['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['name'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="description"><?= htmlspecialchars(t('category_form.description'), ENT_QUOTES, 'UTF-8') ?></label>
                        <textarea id="description" name="description" class="form-textarea" rows="3" maxlength="255"><?= htmlspecialchars($old['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <?php if (isset($errors['description'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                    </div>
                </fieldset>

                <div class="form-actions mt-xl">
                    <a href="/categories" class="btn-secondary"><i class="fa-solid fa-xmark" aria-hidden="true"></i> <?= htmlspecialchars(t('category_form.cancel'), ENT_QUOTES, 'UTF-8') ?></a>
                    <button type="submit" class="btn-primary"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> <?= htmlspecialchars(t('category_form.submit'), ENT_QUOTES, 'UTF-8') ?></button>
                </div>
            </form>
        </div>
