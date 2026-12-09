<?php

namespace App\Enum;


enum InventoryMaintainedEnum: int
{
    case YES = 1;
    case NO = 2;
    case MINIMAL = 3;


    public function label(): string
    {
        return match ($this) {
            self::YES => 'Yes',
            self::NO => 'No',
            self::MINIMAL => 'Minimal',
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
