<?php

declare(strict_types=1);
?>
        <div class="form-card">
            <header class="form-header">
                <div class="flex-between mb-sm">
                    <a href="/assets/<?= $asset->id ?>" class="btn-secondary btn-sm"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Wróć do paszportu maszyny</a>
                    <span class="<?= $asset->approvalStatus->badgeClass() ?>"><i class="fa-solid <?= $asset->approvalStatus->iconClass() ?>" aria-hidden="true"></i> <?= htmlspecialchars($asset->approvalStatus->label()) ?></span>
                </div>
                <h1><i class="fa-solid fa-clipboard-check text-blue" aria-hidden="true"></i> <?= htmlspecialchars($pageTitle) ?></h1>
                <p>Popraw dane maszyny, zatwierdź ją do rejestru albo odrzuć zgłoszenie.</p>
            </header>
            <form action="/assets/<?= $asset->id ?>/review" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <?php if (isset($errors['form'])): ?><p class="form-error" role="alert"><?= htmlspecialchars($errors['form']) ?></p><?php endif; ?>

                <fieldset class="form-section">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-tag text-blue" aria-hidden="true"></i> Dane identyfikacyjne</legend>
                    <div class="form-group">
                        <label for="name">Nazwa urządzenia / maszyny:</label>
                        <input type="text" id="name" name="name" class="form-input" maxlength="150" value="<?= htmlspecialchars($old['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                        <?php if (isset($errors['name'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['name']) ?></span><?php endif; ?>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="serial_number">Numer seryjny (S/N):</label>
                            <input type="text" id="serial_number" name="serial_number" class="form-input font-mono" maxlength="64" value="<?= htmlspecialchars($old['serial_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
                            <?php if (isset($errors['serial_number'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['serial_number']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="status">Status techniczny:</label>
                            <select id="status" name="status" class="form-select" required>
                                <?php foreach ($statuses as $status): ?><option value="<?= htmlspecialchars($status->value) ?>" <?= ($old['status'] ?? 'OPERATIONAL') === $status->value ? 'selected' : '' ?>><?= htmlspecialchars($status->label()) ?></option><?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['status'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['status']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="manufacturer">Producent (opcjonalnie):</label>
                            <input type="text" id="manufacturer" name="manufacturer" class="form-input" maxlength="120" value="<?= htmlspecialchars($old['manufacturer'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['manufacturer'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['manufacturer']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="model">Model i seria (opcjonalnie):</label>
                            <input type="text" id="model" name="model" class="form-input" maxlength="120" value="<?= htmlspecialchars($old['model'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['model'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['model']) ?></span><?php endif; ?>
                        </div>
                    </div>
                </fieldset>

                <fieldset class="form-section mt-lg">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-location-dot text-red" aria-hidden="true"></i> Przypisanie i lokalizacja</legend>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="client_id">Właściciel / klient:</label>
                            <select id="client_id" name="client_id" class="form-select" required>
                                <option value="">-- Wybierz klienta --</option>
                                <?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>" <?= ($old['client_id'] ?? '') === (string) $client['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $client['name']) ?> — <?= htmlspecialchars((string) $client['city']) ?></option><?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['client_id'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['client_id']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="category_id">Kategoria floty:</label>
                            <select id="category_id" name="category_id" class="form-select" required>
                                <option value="">-- Wybierz kategorię --</option>
                                <?php foreach ($categories as $category): ?><option value="<?= (int) $category['id'] ?>" <?= ($old['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $category['name']) ?></option><?php endforeach; ?>
                            </select>
                            <?php if (isset($errors['category_id'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['category_id']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="location_details">Sektor / hala / dokładna lokalizacja (opcjonalnie):</label>
                        <input type="text" id="location_details" name="location_details" class="form-input" maxlength="255" value="<?= htmlspecialchars($old['location_details'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['location_details'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['location_details']) ?></span><?php endif; ?>
                    </div>
                    <div class="form-group">
                        <label for="assigned_technician_id">Domyślny opiekun techniczny (opcjonalnie):</label>
                        <select id="assigned_technician_id" name="assigned_technician_id" class="form-select">
                            <option value="">-- Brak przypisania --</option>
                            <?php foreach ($technicians as $technician): ?><option value="<?= (int) $technician['id'] ?>" <?= ($old['assigned_technician_id'] ?? '') === (string) $technician['id'] ? 'selected' : '' ?>><?= htmlspecialchars((string) $technician['name']) ?></option><?php endforeach; ?>
                        </select>
                        <?php if (isset($errors['assigned_technician_id'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['assigned_technician_id']) ?></span><?php endif; ?>
                    </div>
                </fieldset>

                <fieldset class="form-section mt-lg">
                    <legend class="font-bold text-sm text-muted mb-md flex-row"><i class="fa-solid fa-shield-halved text-amber" aria-hidden="true"></i> Dane techniczne i przeglądy</legend>
                    <div class="form-grid-2">
                        <div class="form-group">
                            <label for="production_year">Rok produkcji (opcjonalnie):</label>
                            <input type="number" id="production_year" name="production_year" class="form-input" min="1950" max="2100" value="<?= htmlspecialchars($old['production_year'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['production_year'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['production_year']) ?></span><?php endif; ?>
                        </div>
                        <div class="form-group">
                            <label for="udt_number">Numer ewidencyjny UDT (opcjonalnie):</label>
                            <input type="text" id="udt_number" name="udt_number" class="form-input font-mono" maxlength="64" value="<?= htmlspecialchars($old['udt_number'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            <?php if (isset($errors['udt_number'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['udt_number']) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="next_inspection_at">Termin następnego przeglądu (opcjonalnie):</label>
                        <input type="date" id="next_inspection_at" name="next_inspection_at" class="form-input" value="<?= htmlspecialchars($old['next_inspection_at'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (isset($errors['next_inspection_at'])): ?><span class="form-error" role="alert"><?= htmlspecialchars($errors['next_inspection_at']) ?></span><?php endif; ?>
                    </div>
                </fieldset>

                <div class="form-actions mt-xl">
                    <a href="/assets/<?= $asset->id ?>" class="btn-secondary"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Anuluj</a>
                    <button type="submit" name="decision" value="reject" class="btn-secondary" formnovalidate>
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i> Odrzuć maszynę
                    </button>
                    <button type="submit" name="decision" value="save" class="btn-secondary">
                        <i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Zapisz poprawki
                    </button>
                    <button type="submit" name="decision" value="approve" class="btn-primary">
                        <i class="fa-solid fa-check" aria-hidden="true"></i> Zatwierdź maszynę
                    </button>
                </div>
            </form>
        </div>
