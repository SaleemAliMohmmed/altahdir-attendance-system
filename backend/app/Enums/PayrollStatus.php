<?php

namespace App\Enums;

enum PayrollStatus: string
{
    case DRAFT = 'draft';
    case APPROVED = 'approved';
    case PAID = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::DRAFT => 'مسودة',
            self::APPROVED => 'معتمد',
            self::PAID => 'مدفوع',
        };
    }

    public function isFinalized(): bool
    {
        return in_array($this, [self::APPROVED, self::PAID]);
    }
}
