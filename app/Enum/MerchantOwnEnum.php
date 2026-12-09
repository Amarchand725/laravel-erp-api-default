<?php

namespace App\Enum;


enum MerchantOwnEnum: int
{
    case OWNS = 1;
    
    case LEASES = 2;
    
    

    public function label(): string
    {
        return match ($this) {
            self::OWNS => 'Retail',
            self::LEASES => 'Lease',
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
