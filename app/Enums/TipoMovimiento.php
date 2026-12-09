<?php

namespace App\Enums;

/**
 * Catálogo cerrado de tipos del libro mayor (sección 3 de la especificación).
 */
enum TipoMovimiento: string
{
    case Ingreso = 'ingreso';
    case GastoFijo = 'gasto_fijo';
    case GastoVariable = 'gasto_variable';
    case ReposicionStock = 'reposicion_stock';
    case PagoDeuda = 'pago_deuda';
    case LiquidacionSocio = 'liquidacion_socio';
    case RetiroSocio = 'retiro_socio';
    case TransferenciaSalida = 'transferencia_salida';
    case TransferenciaEntrada = 'transferencia_entrada';
    case CambioDivisa = 'cambio_divisa';
    case AporteInversion = 'aporte_inversion';
    case RescateInversion = 'rescate_inversion';
    case Rendimiento = 'rendimiento';

    public function label(): string
    {
        return match ($this) {
            self::Ingreso => 'Ingreso',
            self::GastoFijo => 'Gasto fijo',
            self::GastoVariable => 'Gasto variable',
            self::ReposicionStock => 'Reposición de stock',
            self::PagoDeuda => 'Pago de deuda',
            self::LiquidacionSocio => 'Liquidación a socio',
            self::RetiroSocio => 'Retiro de socio',
            self::TransferenciaSalida => 'Transferencia (salida)',
            self::TransferenciaEntrada => 'Transferencia (entrada)',
            self::CambioDivisa => 'Cambio de divisa',
            self::AporteInversion => 'Aporte a inversión',
            self::RescateInversion => 'Rescate de inversión',
            self::Rendimiento => 'Rendimiento',
        };
    }

    public function corto(): string
    {
        return match ($this) {
            self::Ingreso => 'Ingreso',
            self::GastoFijo => 'Fijo',
            self::GastoVariable => 'Variable',
            self::ReposicionStock => 'Stock',
            self::PagoDeuda => 'Deuda',
            self::Rendimiento => 'Renta',
            default => $this->label(),
        };
    }

    /** Tipos que se pueden cargar como movimiento simple (los demás tienen acción dedicada). */
    public static function simples(): array
    {
        return [self::Ingreso, self::GastoVariable, self::GastoFijo, self::ReposicionStock, self::Rendimiento];
    }

    /** Signo natural para un movimiento simple: +1 entra dinero, -1 sale. */
    public function signo(): int
    {
        return match ($this) {
            self::Ingreso, self::TransferenciaEntrada, self::RescateInversion, self::Rendimiento => 1,
            default => -1,
        };
    }

    public function esIngresoResultado(): bool
    {
        return in_array($this, [self::Ingreso, self::Rendimiento], true);
    }

    public function esEgresoResultado(): bool
    {
        return in_array($this, [self::GastoFijo, self::GastoVariable, self::ReposicionStock], true);
    }

    public static function valores(): array
    {
        return array_column(self::cases(), 'value');
    }
}
