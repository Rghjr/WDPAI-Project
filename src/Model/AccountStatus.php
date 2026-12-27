<?php

declare(strict_types=1);

namespace App\Model;

enum AccountStatus: string
{
    case PENDING = 'PENDING';
    case ACTIVE = 'ACTIVE';
    case REJECTED = 'REJECTED';
    case BLOCKED = 'BLOCKED';

    public function canLogin(): bool
    {
        return $this === self::ACTIVE;
    }

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'OCZEKUJĄCE',
            self::ACTIVE => 'AKTYWNE',
            self::REJECTED => 'ODRZUCONE',
            self::BLOCKED => 'ZABLOKOWANE',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'badge-amber',
            self::ACTIVE => 'badge-green',
            self::REJECTED => 'badge-red',
            self::BLOCKED => 'badge-red',
        };
    }

    public function iconClass(): string
    {
        return match ($this) {
            self::PENDING => 'fa-clock',
            self::ACTIVE => 'fa-circle-check',
            self::REJECTED => 'fa-xmark',
            self::BLOCKED => 'fa-lock',
        };
    }
}
