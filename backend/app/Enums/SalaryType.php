<?php

namespace App\Enums;

enum SalaryType: string
{
    case MONTHLY = 'monthly';
    case HOURLY = 'hourly';

    public function label(): string
    {
        return match ($this) {
            self::MONTHLY => 'راتب شهري',
            self::HOURLY => 'أجر بالساعة',
        };
    }
}
