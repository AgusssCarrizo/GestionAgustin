<?php

namespace App\Enums;

enum RolCuenta: string
{
    case Operativa = 'operativa';
    case ReservaKangoo = 'reserva_kangoo';
    case FondoEmergencia = 'fondo_emergencia';
    case Broker = 'broker';

    public function label(): string
    {
        return match ($this) {
            self::Operativa => 'Operativa',
            self::ReservaKangoo => 'Reserva mantenimiento Kangoo',
            self::FondoEmergencia => 'Fondo de emergencia',
            self::Broker => 'Broker / inversiones',
        };
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
