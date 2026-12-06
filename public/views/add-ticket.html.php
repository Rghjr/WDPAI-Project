<!doctype html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet">
    <script src="https://kit.fontawesome.com/1c520e4603.js" crossorigin="anonymous"></script>
</head>
<body>
    <?php require __DIR__ . '/partials/navigation.html.php'; ?>

    <main class="container">
        
        <div class="form-card">
            <header class="form-header">
                <h1>
                    <i class="fa-solid fa-triangle-exclamation text-red" aria-hidden="true"></i>
                    <?= htmlspecialchars($pageTitle) ?>
                </h1>
                <p>
                    Wypełnij formularz awarii. Dane zostaną natychmiast przekazane do analizy silnikowi <strong>Ollama Smart Diagnosis AI</strong>.
                </p>
            </header>

            <form action="/tickets/add" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <?php if (isset($errors['form'])): ?>
                    <p role="alert" class="form-error"><?= htmlspecialchars($errors['form']) ?></p>
                <?php endif; ?>

                <div class="form-group">
                    <label for="asset_id">Wybierz urządzenie / maszynę z bazy:</label>
                    <select id="asset_id" name="asset_id" class="form-select" required>
                        <option value="">-- Wybierz maszynę z rejestru EAM --</option>
                        <?php foreach ($assets as $asset): ?>
                            <option value="<?= $asset->id ?>" <?= ($old['asset_id'] ?? '') === (string) $asset->id ? 'selected' : '' ?>>
                                #<?= $asset->id ?> – <?= htmlspecialchars($asset->name) ?> (<?= htmlspecialchars($asset->clientName) ?> • S/N: <?= htmlspecialchars($asset->serialNumber) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (isset($errors['asset_id'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['asset_id']) ?></span>
                    <?php endif; ?>
                    <span class="form-hint">Możesz też zeskanować kod QR na maszynie kamerą telefonu.</span>
                </div>

                <div class="form-group">
                    <label for="priority">Poziom pilności / SLA:</label>
                    <select id="priority" name="priority" class="form-select" required>
                        <option value="CRITICAL" <?= ($old['priority'] ?? 'MEDIUM') === 'CRITICAL' ? 'selected' : '' ?>>Krytyczny (Zatrzymanie produkcji • Czas reakcji &lt; 2h)</option>
                        <option value="HIGH" <?= ($old['priority'] ?? 'MEDIUM') === 'HIGH' ? 'selected' : '' ?>>Wysoki (Ograniczona wydajność • Czas reakcji &lt; 6h)</option>
                        <option value="MEDIUM" <?= ($old['priority'] ?? 'MEDIUM') === 'MEDIUM' ? 'selected' : '' ?>>Standardowy (Usterka bieżąca • Czas reakcji &lt; 24h)</option>
                        <option value="LOW" <?= ($old['priority'] ?? 'MEDIUM') === 'LOW' ? 'selected' : '' ?>>Niski (Planowany przegląd lub drobna regulacja)</option>
                    </select>
                    <?php if (isset($errors['priority'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['priority']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="title">Tytuł zgłoszenia / krótki opis problemu:</label>
                    <input type="text" id="title" name="title" class="form-input" maxlength="120" value="<?= htmlspecialchars($old['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>" placeholder="np. Spadek ciśnienia oleju w przekładni, nietypowe wibracje" required>
                    <?php if (isset($errors['title'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['title']) ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="description">Szczegółowy opis objawów (dane dla modelu AI Ollama):</label>
                    <textarea id="description" name="description" class="form-textarea" rows="5" placeholder="Opisz objawy, kody błędów z falownika/sterownika PLC, odczyty wibracji i temperatury..." required><?= htmlspecialchars($old['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                    <?php if (isset($errors['description'])): ?>
                        <span class="form-error" role="alert"><?= htmlspecialchars($errors['description']) ?></span>
                    <?php endif; ?>
                    <span class="form-hint">
                        <i class="fa-solid fa-brain text-ai"></i>
                        Im dokładniejszy opis parametrów, tym trafniejsze sugestie wygeneruje lokalny model Ollama.
                    </span>
                </div>

                <div class="form-group">
                    <label for="photo">Załącz zdjęcie uszkodzenia / tabliczki znamionowej (opcjonalnie):</label>
                    <input type="file" id="photo" name="photo" class="form-input" accept="image/jpeg,image/png,image/webp">
                    <span class="form-hint">Dopuszczalne formaty: JPG, PNG, WebP do 5MB.</span>
                </div>

                <div class="form-actions">
                    <a href="/tickets" class="btn-secondary">Anuluj</a>
                    <button type="submit" class="btn-ai">
                        <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i> Generuj diagnozę AI i Wyślij
                    </button>
                </div>
            </form>
        </div>

    </main>
</body>
</html>
