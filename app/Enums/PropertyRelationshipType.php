<?php

namespace App\Enums;

enum PropertyRelationshipType: string
{
    case Owner = 'owner';
    case Agency = 'agency';
    case Partner = 'partner';

    public static function options(): array
    {
        return array_combine(
            array_map(fn ($c) => $c->value, self::cases()),
            array_map(fn ($c) => str($c->value)->title()->toString(), self::cases()),
        );
    }
}
