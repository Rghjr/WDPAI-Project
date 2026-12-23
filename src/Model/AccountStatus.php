<?php

declare(strict_types=1);

namespace App\Model;

enum AccountStatus: string
{
    case PENDING = 'PENDING';
    case ACTIVE = 'ACTIVE';
    case REJECTED = 'REJECTED';

    public function canLogin(): bool
    {
        return $this === self::ACTIVE;
    }
}
