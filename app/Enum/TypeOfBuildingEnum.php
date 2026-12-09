<?php

namespace App\Enum;


enum TypeOfBuildingEnum: int
{
    case RETAIL = 1;
    
    case OFFICE = 2;
    
    case WAREHOUSE = 3;

    case MIXED_USE = 4;


    public function label(): string
    {
        return match ($this) {
            self::RETAIL => 'Retail',
            self::OFFICE => 'Office',
            self::WAREHOUSE => 'Warehouse',
            self::MIXED_USE => 'Mixed Use',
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
