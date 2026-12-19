<?php

declare(strict_types=1);

namespace App\Model;

enum AssetApprovalStatus: string
{
    case PENDING = 'PENDING';
    case APPROVED = 'APPROVED';
    case REJECTED = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'OCZEKUJĄCA',
            self::APPROVED => 'ZATWIERDZONA',
            self::REJECTED => 'ODRZUCONA',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::PENDING => 'badge-amber',
            self::APPROVED => 'badge-green',
            self::REJECTED => 'badge-red',
        };
    }

    public function iconClass(): string
    {
        return match ($this) {
            self::PENDING => 'fa-clock',
            self::APPROVED => 'fa-check',
            self::REJECTED => 'fa-xmark',
        };
    }
}
