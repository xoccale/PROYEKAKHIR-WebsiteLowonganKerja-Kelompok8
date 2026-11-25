<?php

namespace App\Enums;

enum WorkSystem: string
{
    case Wfo = 'wfo';
    case Wfh = 'wfh';
    case Hybrid = 'hybrid';

    public function label(): string
    {
        return match ($this) {
            self::Wfo => 'WFO',
            self::Wfh => 'WFH',
            self::Hybrid => 'Hybrid',
        };
    }
}
