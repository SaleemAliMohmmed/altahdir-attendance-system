<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case PRESENT = 'present';
    case LATE = 'late';
    case ABSENT = 'absent';
    case HALF_DAY = 'half_day';
    case ON_LEAVE = 'on_leave';

    public function label(): string
    {
        return match ($this) {
            self::PRESENT => 'حاضر',
            self::LATE => 'متأخر',
            self::ABSENT => 'غائب',
            self::HALF_DAY => 'نصف يوم',
            self::ON_LEAVE => 'في إجازة',
        };
    }

    public function isPresent(): bool
    {
        return in_array($this, [self::PRESENT, self::LATE, self::HALF_DAY]);
    }
}
