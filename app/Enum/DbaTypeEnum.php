<?php

namespace App\Enum;


enum DbaTypeEnum: string
{
    case NORMAL = 'normal';
    case SALES = 'sales';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
