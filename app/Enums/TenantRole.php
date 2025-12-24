<?php

namespace App\Enums;

enum TenantRole: string
{
    case Owner = 'owner';
    case OpsManager = 'ops_manager';
    case OpsAgent = 'ops_agent';
    case Viewer = 'viewer';

    public static function options(): array
    {
        return array_combine(
            array_map(fn ($c) => $c->value, self::cases()),
            array_map(fn ($c) => str($c->value)->replace('_', ' ')->title()->toString(), self::cases()),
        );
    }
}
