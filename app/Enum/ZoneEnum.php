<?php

namespace App\Enum;


enum ZoneEnum: int
{
    case COMMERCIAL = 1;
    
    case RESIDENTIAL = 2;
    
    case INDUSTRIAL = 3;

    case MIXED = 4;


    public function label(): string
    {
        return match ($this) {
            self::COMMERCIAL => 'Commercial',
            self::RESIDENTIAL => 'Residential',
            self::INDUSTRIAL => 'Industrial',
            self::MIXED => 'Mixed',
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
