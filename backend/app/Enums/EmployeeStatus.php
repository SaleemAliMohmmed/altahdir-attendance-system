<?php

namespace App\Enums;

enum EmployeeStatus: string
{
    case ACTIVE = 'active';
    case INACTIVE = 'inactive';
    case ON_LEAVE = 'on_leave';
    case TERMINATED = 'terminated';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE => 'نشط',
            self::INACTIVE => 'غير نشط',
            self::ON_LEAVE => 'في إجازة',
            self::TERMINATED => 'تم إنهاء الخدمة',
        };
    }

    public function isActive(): bool
    {
        return $this === self::ACTIVE;
    }
}
