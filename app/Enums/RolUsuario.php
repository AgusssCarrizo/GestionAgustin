<?php

namespace App\Enums;

enum RolUsuario: string
{
    case Admin = 'admin';
    case LectorUnidad = 'lector_unidad';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador (acceso total)',
            self::LectorUnidad => 'Lector de unidad (solo su empresa)',
        };
    }
}
