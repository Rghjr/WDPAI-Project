<?php

declare(strict_types=1);

$totalCategories = count($categories);
?>
        <header class="dashboard-header mb-lg">
            <div>
                <h1 class="text-xl font-extrabold flex-row">
                    <i class="fa-solid fa-tags text-blue" aria-hidden="true"></i>
                    Kategorie Maszyn
                </h1>
                <p class="greeting-subtitle">
                    Lista kategorii maszyn w rejestrze EAM wraz z kategoriami z danych demonstracyjnych (PostgreSQL)
                </p>
            </div>
            <div class="flex-row flex-wrap gap-sm">
                <span class="meta-pill">
                    Łącznie kategorii w bazie: <strong class="text-blue"><?= $totalCategories ?></strong>
                </span>
                <a href="/categories/add" class="btn-primary">
                    <i class="fa-solid fa-circle-plus" aria-hidden="true"></i> Dodaj kategorię
                </a>
            </div>
        </header>

        <section class="data-table-container">
            <div class="table-responsive">
                <table class="data-table data-table--stack" aria-label="Lista kategorii maszyn">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Nazwa Kategorii</th>
                            <th scope="col">Opis</th>
                            <th scope="col">Maszyny</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($categories)): ?>
                            <tr>
                                <td colspan="4" class="text-muted">Brak kategorii w bazie. Dodaj pierwszą kategorię.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($categories as $category): ?>
                                <tr>
                                    <td class="font-mono" data-label="ID">#<?= $category->id ?></td>
                                    <td class="font-bold" data-label="Nazwa kategorii"><?= htmlspecialchars($category->name, ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Opis"><?= htmlspecialchars($category->description ?? '—', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td data-label="Maszyny"><span class="font-bold"><?= $category->assetCount ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
