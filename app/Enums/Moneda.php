<?php

namespace App\Enums;

enum Moneda: string
{
    case ARS = 'ARS';
    case USD = 'USD';

    public function simbolo(): string
    {
        return $this === self::USD ? 'US$' : '$';
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
