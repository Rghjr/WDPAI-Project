<?php

declare(strict_types=1);

$formAction = '/clients/' . $client->id . '/edit';
$formIconClass = 'fa-pen-to-square';
$formSubtitle = 'Popraw dane firmy klienta i lokalizację GPS.';
$submitLabel = 'Zapisz zmiany';
require __DIR__ . '/partials/client-form.html.php';
