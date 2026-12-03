<?php

namespace App\Enums;

enum VerificationMethod: string
{
    case BUTTON = 'button';
    case BIOMETRIC = 'biometric';
    case PIN = 'pin';
    case MANUAL = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::BUTTON => 'تحضير مباشر (زر التطبيق)',
            self::BIOMETRIC => 'بصمة حيوية',
            self::PIN => 'رمز سري (PIN)',
            self::MANUAL => 'إدخال يدوي من الإدارة',
        };
    }
}
