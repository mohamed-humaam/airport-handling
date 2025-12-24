<?php

namespace App\Enums;

enum PropertyAccessLevel: string
{
    case Full = 'full';
    case Ops = 'ops';
    case View = 'view';

    public static function options(): array
    {
        return array_combine(
            array_map(fn ($c) => $c->value, self::cases()),
            array_map(fn ($c) => strtoupper($c->value), self::cases()),
        );
    }
}
