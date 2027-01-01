<?php

declare(strict_types=1);

$totalCategories = count($categories);
?>
        <header class="dashboard-header mb-lg">
            <div>
                <h1 class="text-xl font-extrabold flex-row">
                    <i class="fa-solid fa-tags text-blue" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('categories.title'), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="greeting-subtitle">
                    <?= htmlspecialchars(t('categories.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">
                    <?= htmlspecialchars(t('categories.total'), ENT_QUOTES, 'UTF-8') ?> <strong class="text-blue"><?= $totalCategories ?></strong>
                </span>
                <a href="/categories/add" class="btn-primary">
                    <i class="fa-solid fa-circle-plus" aria-hidden="true"></i> <?= htmlspecialchars(t('categories.add'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </header>

        <section class="data-table-container">
            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="<?= htmlspecialchars(t('categories.table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('categories.col_id'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('categories.col_name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('categories.col_description'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('categories.col_assets'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="4" class="text-muted"><?= htmlspecialchars(t('categories.empty'), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td class="font-mono" data-label="<?= htmlspecialchars(t('categories.cell_id'), ENT_QUOTES, 'UTF-8') ?>">#<?= $category->id ?></td>
                                    <td class="font-bold" data-label="<?= htmlspecialchars(t('categories.cell_name'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($category->name, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="<?= htmlspecialchars(t('categories.cell_description'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($category->description ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="<?= htmlspecialchars(t('categories.cell_assets'), ENT_QUOTES, 'UTF-8') ?>"><span class="font-bold"><?= $category->assetCount ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
