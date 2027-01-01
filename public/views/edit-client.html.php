<?php

declare(strict_types=1);

$formAction = '/clients/' . $client->id . '/edit';
$formIconClass = 'fa-pen-to-square';
$formSubtitle = t('client_form.edit_subtitle');
$submitLabel = t('client_form.edit_submit');
require __DIR__ . '/partials/client-form.html.php';
