<?php

namespace App\Enums;

enum TenantType: string
{
    case Agency = 'agency';
    case PropertyOwner = 'property_owner';
    case Hybrid = 'hybrid';

    public static function options(): array
    {
        return array_combine(
            array_map(fn ($c) => $c->value, self::cases()),
            array_map(fn ($c) => str($c->value)->replace('_', ' ')->title()->toString(), self::cases()),
        );
    }
}
