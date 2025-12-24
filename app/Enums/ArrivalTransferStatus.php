<?php

namespace App\Enums;

enum ArrivalTransferStatus: string
{
    case Planned = 'planned';
    case Departed = 'departed';
    case Boarded = 'boarded';
    case Missed = 'missed';
    case Changed = 'changed';
    case Cancelled = 'cancelled';
    case Completed = 'completed';

    public static function options(): array
    {
        return array_combine(
            array_map(fn ($c) => $c->value, self::cases()),
            array_map(fn ($c) => str($c->value)->replace('_', ' ')->title()->toString(), self::cases()),
        );
    }
}
