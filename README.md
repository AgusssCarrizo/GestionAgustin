# Sistema de Gestión Financiera, Cajas e Inversiones

Implementación del MVP v2 descripto en `Especificación del Sistema de Gestión Financiera y Patrimonial.pdf`
(PHP 8.2+ · Laravel 13 · Blade + Tailwind 4 · MySQL/PostgreSQL).

## Puesta en marcha

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # configurar DB_* (MySQL de Laragon por defecto)
php artisan migrate --seed                          # estructura base: unidades, rubros, cajas, socios, parámetros, admin
php artisan serve
```

- Usuario inicial: el que definen `ADMIN_EMAIL` / `ADMIN_PASSWORD` en `.env` (por defecto `admin@gestion.local` / `cambiar-esta-clave`). **Cambiá la clave** en Configuración › Usuarios.
- Datos de ejemplo para probar: `php artisan migrate:fresh --seed --seeder=DemoSeeder` (borra todo y carga movimientos ficticios del mes en curso).
- Para empezar con datos reales: `php artisan migrate:fresh --seed` y luego cargar saldos iniciales en Configuración › Cuentas.
- Tests: `php artisan test` (usa SQLite en memoria).

## Despliegue en Render + Neon

1. **Neon**: crear un proyecto en la región *AWS US East 1 (N. Virginia)* y copiar la connection string
   **directa** (en el panel de Neon, *Connect* con "Connection pooling" desactivado; el host no debe tener `-pooler`):
   `postgresql://usuario:clave@ep-xxx.us-east-1.aws.neon.tech/neondb?sslmode=require`.
   Con el endpoint pooled (PgBouncer) las migraciones fallan.
2. Subir el proyecto a un repositorio de GitHub/GitLab (el `.env` y el PDF quedan fuera de la imagen por `.dockerignore`).
3. **Render** › New › *Blueprint* › elegir el repositorio. Toma `render.yaml` y pide las variables secretas:
   - `APP_KEY`: salida de `php artisan key:generate --show`.
   - `DB_URL`: la connection string de Neon.
   - `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` (10+ caracteres): usuario inicial.
4. En cada arranque el contenedor corre `migrate --force` y `sistema:inicializar` (este último solo crea la
   estructura base si la base está vacía; nunca pisa datos).
5. En el celular: abrir la URL `https://<servicio>.onrender.com` y "Agregar a pantalla de inicio".

El plan gratis de Render apaga el servicio tras 15 minutos sin uso; la primera visita tarda ~1 minuto en despertar.

## Pantallas

| Pantalla | Ruta | Qué hace |
|---|---|---|
| Tablero | `/` | Patrimonio, liquidez, estado de resultados por unidad (con detalle por rubro), semáforo de gastos fijos, excedente dolarizable, saldos, deudas y pendiente a socios. |
| Carga rápida | `/cargar` | Movimiento simple (monto, tipo, unidad, rubro, cuenta, nota) + **Transferir**, **Comprar USD** y **Cobrar y repartir**. Recuerda la última unidad/cuenta usada. |
| Vencimientos | `/vencimientos` | Generados desde la plantilla de gastos fijos; botón **Pagado** que crea el movimiento y descuenta de la cuenta. |
| Deudas 2027 | `/deudas` | Por acreedor: capital, saldo, barra de cuotas y de capital, **Registrar pago** (`pago_deuda`). |
| Inversiones y Meta 2028 | `/inversiones` | Cartera por 3 baldes, tenencias con P. promedio / P. mercado / G-P, Compra / Venta / Renta, termómetro Caja USD + Balde 2. |
| Cierre mensual | `/cierre` | Cascada: (1) fijos + cuotas, (2) reserva Kangoo + fondo de emergencia, (3) excedente a dolarizar; guarda una foto por mes. |
| Libro mayor | `/movimientos` | Todas las líneas con filtros; ver/editar/anular un asiento completo (`grupo_id`). |
| PampaFlow | `/pampaflow` | Socios (cuenta corriente y transferencias) y proyectos/clientes. |
| Configuración | `/config` | Cuentas, gastos fijos, plan de cuentas, unidades, parámetros y usuarios. |

## Decisiones de diseño (donde la especificación dejaba margen)

- **Monto con signo**: `movimientos.monto` es positivo si entra a la cuenta y negativo si sale. Saldo = `saldo_inicial + SUM(monto)`. El usuario siempre carga montos positivos; el signo lo pone el tipo.
- **Montos en formato argentino**: se acepta `1.234,56`, `1234,56` o `1234.56`. `30.000` se interpreta como treinta mil (para decimales usar coma).
- **Pago cruzado automático (regla 1)**: cada cuenta tiene una unidad dueña. Si se registra un gasto/ingreso de una unidad usando la caja de otra (ej. el Banco Campo paga el alquiler del Bazar), en el mismo asiento se genera el par `transferencia_salida` / `transferencia_entrada`. Así el Campo no muestra un gasto, el Bazar muestra el gasto y el subsidio recibido.
- **Transferencias al broker**: si el destino es una cuenta con rol *broker*, el par se registra como `aporte_inversion` (y desde el broker como `rescate_inversion`).
- **Cobrar y repartir (regla 5)**: el socio marcado como *titular* recibe un `retiro_socio` (sale de la caja de PampaFlow, entra a la caja personal elegida). Los demás generan `liquidacion_socio` y suman a su `saldo_pendiente_pago`; al transferirles se marca con **Transferido** en PampaFlow. El remanente queda como fondo de la empresa. Si se elige proyecto, se actualiza `monto_cobrado` y se finaliza al completarse.
- **Excedente personal**: solo suman las cuentas marcadas *computa excedente* (por defecto Caja Personal, Mercado Pago, Banco, Banco Campo, Caja Remís). Las cajas de unidades *empresa* (Bazar, PampaFlow) nunca cuentan. Si la caja de una empresa no alcanza para sus vencimientos, el déficit entra en el paso 1 de la cascada.
- **Cascada**: fondo de emergencia = meses (parámetro) × gastos fijos de unidades no‑empresa. La sugerencia del paso 3 es *precancelar* si hay deudas con TNA ≥ “tasa de deuda cara” antes del año de fase terreno; si no, *invertir* en Balde 2.
- **Anular** un asiento borra todas sus líneas y revierte efectos: vencimiento vuelve a pendiente, saldo/cuotas de deuda y tenencias se recalculan desde su historial, se ajusta la cuenta corriente del socio y lo cobrado del proyecto. Solo los movimientos simples se editan en el lugar; los compuestos se anulan y se vuelven a cargar.
- **Conversión**: cada línea guarda `tc_referencia` y `monto_usd_eq`. Los reportes en ARS convierten USD al TC de cada movimiento; los saldos y la cartera usan el TC de referencia vigente (parámetro, actualizable al comprar USD).
- **Rol restringido**: `users.rol = lector_unidad` + `unidad_id`. Ese usuario solo accede a `/unidades/{su unidad}/reporte` (estado de resultados, cuentas, movimientos, socios y proyectos de su unidad) y no puede escribir.

## Tablas agregadas a las 10 de la especificación

`parametros` (TC, meta terreno, reserva Kangoo, meses de fondo, etc.), `cierres_mensuales` (foto de cada cierre) y `pagos_deuda` (capital aplicado por pago, para poder recalcular/anular). En `movimientos` se agregaron `deuda_id`, `socio_id`, `proyecto_id` y `user_id` para trazabilidad, y en `cuentas` `unidad_id`, `rol`, `computa_excedente` y `computa_meta`.

## Estructura

- `app/Services/Ledger.php` — único punto de escritura del libro mayor; toda operación compuesta va en `DB::transaction()`.
- `app/Services/Finanzas.php` — saldos, estados de resultados, semáforo, cascada, cartera y meta.
- `app/Enums` — catálogo cerrado de tipos de movimiento, monedas, baldes, etc.
- `app/Http/Requests` — Form Requests de cada operación y ABM.
- `tests/Feature` — reglas de negocio (`LedgerTest`) y pantallas/permisos (`PantallasTest`).
