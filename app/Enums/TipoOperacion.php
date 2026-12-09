<?php

namespace App\Enums;

enum TipoOperacion: string
{
    case Compra = 'compra';
    case Venta = 'venta';
    case RentaCupon = 'renta_cupon';

    public function label(): string
    {
        return match ($this) {
            self::Compra => 'Compra',
            self::Venta => 'Venta',
            self::RentaCupon => 'Renta / cupón',
        };
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
