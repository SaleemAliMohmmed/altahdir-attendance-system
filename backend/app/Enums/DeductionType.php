<?php

namespace App\Enums;

enum DeductionType: string
{
    case HOURLY_ABSENCE = 'hourly_absence';
    case LATE_PENALTY = 'late_penalty';
    case FLAT_RATE = 'flat_rate';
    case UNPAID_LEAVE = 'unpaid_leave';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::HOURLY_ABSENCE => 'خصم غياب بالساعات',
            self::LATE_PENALTY => 'غرامة تأخير',
            self::FLAT_RATE => 'خصم مقطوع',
            self::UNPAID_LEAVE => 'خصم إجازة غير مدفوعة',
            self::OTHER => 'تعديل آخر',
        };
    }
}
