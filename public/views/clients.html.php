<?php

declare(strict_types=1);

$totalClients = count($clients);
?>
        <header class="dashboard-header mb-lg">
            <div>
                <h1 class="text-xl font-extrabold flex-row">
                    <i class="fa-solid fa-building text-blue" aria-hidden="true"></i>
                    <?= htmlspecialchars(t('clients.title'), ENT_QUOTES, 'UTF-8') ?>
                </h1>
                <p class="greeting-subtitle">
                    <?= htmlspecialchars(t('clients.subtitle'), ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">
                    <?= htmlspecialchars(t('clients.total'), ENT_QUOTES, 'UTF-8') ?> <strong class="text-blue"><?= $totalClients ?></strong>
                </span>
                <a href="/clients/add" class="btn-primary">
                    <i class="fa-solid fa-circle-plus" aria-hidden="true"></i> <?= htmlspecialchars(t('clients.add'), ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
        </header>

        <section class="data-table-container">
            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="<?= htmlspecialchars(t('clients.table_aria'), ENT_QUOTES, 'UTF-8') ?>">
                    <thead>
                        <tr>
                            <th scope="col"><?= htmlspecialchars(t('clients.col_id'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('clients.col_name'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('clients.col_address'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('clients.col_city'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('clients.col_coordinates'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('clients.col_assets'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col"><?= htmlspecialchars(t('clients.col_open_tickets'), ENT_QUOTES, 'UTF-8') ?></th>
                            <th scope="col" class="text-right"><?= htmlspecialchars(t('clients.col_action'), ENT_QUOTES, 'UTF-8') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clients)): ?>
                            <tr>
                                <td colspan="8" class="text-muted"><?= htmlspecialchars(t('clients.empty'), ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td class="font-mono" data-label="<?= htmlspecialchars(t('clients.cell_id'), ENT_QUOTES, 'UTF-8') ?>">#<?= $client->id ?></td>
                                    <td class="font-bold" data-label="<?= htmlspecialchars(t('clients.cell_name'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client->name, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="<?= htmlspecialchars(t('clients.cell_address'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client->address, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="<?= htmlspecialchars(t('clients.cell_city'), ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($client->city, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="font-mono text-xs" data-label="<?= htmlspecialchars(t('clients.cell_coordinates'), ENT_QUOTES, 'UTF-8') ?>">
                                        <?php if ($client->latitude !== null && $client->longitude !== null): ?>
                                            <?= htmlspecialchars(number_format($client->latitude, 6, '.', ''), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(number_format($client->longitude, 6, '.', ''), ENT_QUOTES, 'UTF-8') ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="<?= htmlspecialchars(t('clients.cell_assets'), ENT_QUOTES, 'UTF-8') ?>"><span class="font-bold"><?= $client->assetCount ?></span></td>
                                    <td data-label="<?= htmlspecialchars(t('clients.cell_open_tickets'), ENT_QUOTES, 'UTF-8') ?>"><span class="font-bold"><?= $client->activeTicketsCount ?></span></td>
                                    <td class="text-right" data-label="<?= htmlspecialchars(t('clients.cell_action'), ENT_QUOTES, 'UTF-8') ?>">
                                        <a href="/clients/<?= $client->id ?>/edit" class="btn-secondary btn-sm">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> <?= htmlspecialchars(t('clients.edit'), ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
