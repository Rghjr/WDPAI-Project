<?php

declare(strict_types=1);

function t(string $key): string
{
    static $catalog = null;

    if ($catalog === null) {
        $catalog = require dirname(__DIR__) . '/lang/pl.php';
    }

    return isset($catalog[$key]) && is_string($catalog[$key]) ? $catalog[$key] : $key;
}
