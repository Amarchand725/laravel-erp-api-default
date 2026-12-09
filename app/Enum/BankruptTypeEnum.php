<?php

namespace App\Enum;


enum BankruptTypeEnum: int
{
    case PERSONAL_BANKRUPTCY = 1;
    
    case BUSINESS_BANKRUPTCY = 2;

    case BOTH_PERSONAL_AND_BUSINESS_BANKRUPTCY = 3;

    case NONE = 4;

    public function label(): string
    {
        return match ($this) {
            self::PERSONAL_BANKRUPTCY => 'Personal Bankruptcy',
            self::BUSINESS_BANKRUPTCY => 'Business Bankruptcy',
            self::BOTH_PERSONAL_AND_BUSINESS_BANKRUPTCY => 'Both Personal and Business Bankruptcy',
            self::NONE => 'None',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public static function toArray(): array
    {
        $data = [];

        foreach (self::cases() as $case) {
            $data[$case->value] = $case->label();
        }

        return $data;
    }
   
}
