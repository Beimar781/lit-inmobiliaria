<?php

namespace App\Services;

use App\Events\IndicadoresActualizados;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Punto único para avisar al panel de indicadores (CU33) que hubo un cambio.
 * Lo llaman los observadores de los modelos, nunca los controladores.
 *
 * - Siempre invalida la caché de 60 s del panel (todas las claves de periodo y agente).
 * - Emite el evento por Reverb solo si hay una conexión de difusión configurada.
 * - Jamás rompe la operación original: si Reverb no responde, se anota una advertencia y se sigue.
 */
class EmisorDeIndicadores
{
    private const CLAVE_VERSION = 'indicadores:version';
    private const CLAVE_CAIDO = 'indicadores:difusion_caida';
    /** Si Reverb falla, no se vuelve a intentar durante este tiempo (evita encolar esperas en cada guardado). */
    private const SEGUNDOS_CAIDO = 30;
    /** Avisos idénticos (mismo tipo y agente) dentro de esta ventana se funden en uno solo. */
    private const VENTANA_MS = 250;

    private static int $pausas = 0;

    /** @var array<string, float> */
    private static array $ultimos = [];

    /** Versión de la caché: forma parte de la clave de IndicadoresService, así que cambiarla invalida todo. */
    public static function version(): string
    {
        return (string) Cache::get(self::CLAVE_VERSION, '0');
    }

    public static function invalidarCache(): void
    {
        try {
            Cache::forever(self::CLAVE_VERSION, (string) microtime(true));
        } catch (Throwable $e) {
            Log::warning('No se pudo invalidar la caché de indicadores: '.$e->getMessage());
        }
    }

    /** Ejecuta algo sin emitir avisos (seeders, importaciones). Al terminar invalida la caché una sola vez. */
    public static function sinAvisos(callable $trabajo): mixed
    {
        self::$pausas++;
        try {
            return $trabajo();
        } finally {
            self::$pausas--;
            self::invalidarCache();
        }
    }

    public static function avisar(string $tipo, ?int $idAgente = null): void
    {
        if (self::$pausas > 0) {
            return;
        }
        // Comandos de consola (seeders, depuración, migraciones) no avisan; las pruebas sí, para poder verificarlo.
        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            return;
        }

        self::invalidarCache();

        if (! self::hayDifusion()) {
            return;
        }

        $clave = $tipo.'|'.($idAgente ?? 0);
        $ahora = microtime(true) * 1000;
        if (isset(self::$ultimos[$clave]) && $ahora - self::$ultimos[$clave] < self::VENTANA_MS) {
            return;
        }
        self::$ultimos[$clave] = $ahora;

        try {
            if (Cache::get(self::CLAVE_CAIDO)) {
                return;
            }
            event(new IndicadoresActualizados($tipo, $idAgente));
        } catch (Throwable $e) {
            Log::warning('No se pudo avisar al panel de indicadores por Reverb: '.$e->getMessage());
            try {
                Cache::put(self::CLAVE_CAIDO, true, self::SEGUNDOS_CAIDO);
            } catch (Throwable) {
            }
        }
    }

    /** Hay conexión de difusión usable (no "null" y, si es Reverb, con sus credenciales). */
    public static function hayDifusion(): bool
    {
        $conexion = config('broadcasting.default');
        if (! $conexion || $conexion === 'null') {
            return false;
        }
        if ($conexion === 'reverb') {
            $c = config('broadcasting.connections.reverb');

            return filled($c['key'] ?? null) && filled($c['secret'] ?? null) && filled($c['app_id'] ?? null) && filled($c['options']['host'] ?? null);
        }

        return true;
    }

    /** Solo para pruebas. */
    public static function reiniciar(): void
    {
        self::$pausas = 0;
        self::$ultimos = [];
        Cache::forget(self::CLAVE_CAIDO);
    }
}
