<?php

namespace App\Enum;


enum FootageBussinessEnum: int
{
    case UNDER_1000_SQ_FT = 1;
    
    case RANGE_1000_5000_SQ_FT = 2;
    
    case RANGE_5000_10000_SQ_FT = 3;

    case OVER_10000_SQ_FT = 4;


    public function label(): string
    {
        return match ($this) {
            self::UNDER_1000_SQ_FT => 'Under 1,000 sq ft',
            self::RANGE_1000_5000_SQ_FT => '1,000 - 5,000 sq ft',
            self::RANGE_5000_10000_SQ_FT => '5,000 - 10,000 sq ft',
            self::OVER_10000_SQ_FT => 'Over 10,000 sq ft',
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
