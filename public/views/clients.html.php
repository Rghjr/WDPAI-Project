<?php

declare(strict_types=1);

$totalClients = count($clients);
?>
        <header class="dashboard-header mb-lg">
            <div>
                <h1 class="text-xl font-extrabold flex-row">
                    <i class="fa-solid fa-building text-blue" aria-hidden="true"></i>
                    Rejestr Firm Klientów
                </h1>
                <p class="greeting-subtitle">
                    Lista firm obsługiwanych przez serwis wraz z adresami i współrzędnymi GPS (PostgreSQL)
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">
                    Łącznie firm w bazie: <strong class="text-blue"><?= $totalClients ?></strong>
                </span>
                <a href="/clients/add" class="btn-primary">
                    <i class="fa-solid fa-circle-plus" aria-hidden="true"></i> Dodaj firmę
                </a>
            </div>
        </header>

        <section class="data-table-container">
            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="Lista firm klientów">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Nazwa Firmy</th>
                            <th scope="col">Adres</th>
                            <th scope="col">Miasto</th>
                            <th scope="col">Współrzędne GPS</th>
                            <th scope="col">Maszyny</th>
                            <th scope="col">Otwarte Zgłoszenia</th>
                            <th scope="col" class="text-right">Akcja</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clients)): ?>
                            <tr>
                                <td colspan="8" class="text-muted">Brak firm w bazie. Dodaj pierwszą firmę.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($clients as $client): ?>
                                <tr>
                                    <td class="font-mono" data-label="ID">#<?= $client->id ?></td>
                                    <td class="font-bold" data-label="Nazwa firmy"><?= htmlspecialchars($client->name, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Adres"><?= htmlspecialchars($client->address, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Miasto"><?= htmlspecialchars($client->city, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="font-mono text-xs" data-label="Współrzędne GPS">
                                        <?php if ($client->latitude !== null && $client->longitude !== null): ?>
                                            <?= htmlspecialchars(number_format($client->latitude, 6, '.', ''), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(number_format($client->longitude, 6, '.', ''), ENT_QUOTES, 'UTF-8') ?>
                                        <?php else: ?>
                                            —
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Maszyny"><span class="font-bold"><?= $client->assetCount ?></span></td>
                                    <td data-label="Otwarte zgłoszenia"><span class="font-bold"><?= $client->activeTicketsCount ?></span></td>
                                    <td class="text-right" data-label="Akcja">
                                        <a href="/clients/<?= $client->id ?>/edit" class="btn-secondary btn-sm">
                                            <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Edytuj
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
