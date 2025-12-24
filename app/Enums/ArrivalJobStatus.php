<?php

namespace App\Enums;

enum ArrivalJobStatus: string
{
    case Expected  = 'expected';
    case Arrived   = 'arrived';
    case Onboarded = 'onboarded';
    case NoShow    = 'no_show';
    case Cancelled = 'cancelled';

    public static function options(): array
    {
        return array_combine(
            array_map(fn ($c) => $c->value, self::cases()),
            array_map(fn ($c) => str($c->value)->replace('_', ' ')->title()->toString(), self::cases()),
        );
    }
}
