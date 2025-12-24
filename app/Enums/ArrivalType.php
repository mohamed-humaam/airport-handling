<?php

namespace App\Enums;

enum ArrivalType: string
{
    case International = 'international';
    case Domestic      = 'domestic';
    case Speedboat     = 'speedboat';
    case Seaplane      = 'seaplane';
    case Other         = 'other';

    public static function options(): array
    {
        return [
            self::International->value => 'International Flight',
            self::Domestic->value      => 'Domestic Flight',
            self::Speedboat->value     => 'Speedboat',
            self::Seaplane->value      => 'Seaplane',
            self::Other->value         => 'Other',
        ];
    }
}
