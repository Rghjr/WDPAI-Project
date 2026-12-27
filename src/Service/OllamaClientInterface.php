<?php

declare(strict_types=1);

namespace App\Service;

interface OllamaClientInterface
{
    public function generate(string $prompt): string;
}
