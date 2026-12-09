<?php

namespace App\Enums;

enum Balde: string
{
    case Liquidez = 'liquidez';
    case RentaFijaUsd = 'renta_fija_usd';
    case Crecimiento = 'crecimiento';

    public function label(): string
    {
        return match ($this) {
            self::Liquidez => 'Balde 1 · Liquidez diaria (ARS)',
            self::RentaFijaUsd => 'Balde 2 · Meta Terreno y Reserva (USD)',
            self::Crecimiento => 'Balde 3 · Crecimiento largo plazo',
        };
    }

    public function corto(): string
    {
        return match ($this) {
            self::Liquidez => 'Liquidez',
            self::RentaFijaUsd => 'Renta fija USD',
            self::Crecimiento => 'Crecimiento',
        };
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
