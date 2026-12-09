<?php

namespace App\Enum;


enum DesignationEnum: string
{
    case OWNER = 'owner';
    case MANAGER = 'manager';
    case EMPLOYEE = 'employee';
    case PARTER = 'partner';
    case CEO = 'ceo';
    case CTO = 'cto';
    case PRESIDENT = 'president';
    case VICE_PRESIDENT = 'vice_president';
    case DIRECTOR = 'director';
    case OTHER = 'other';

    public function label(): string
    {
        return match ($this) {
            self::OWNER => 'Owner',
            self::MANAGER => 'Manager',
            self::EMPLOYEE => 'Employee',
            self::PARTER => 'Partner',
            self::CEO => 'CEO',
            self::CTO => 'CTO',
            self::PRESIDENT => 'President',
            self::VICE_PRESIDENT => 'Vice President',
            self::DIRECTOR => 'Director',
            self::OTHER => 'Other',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
