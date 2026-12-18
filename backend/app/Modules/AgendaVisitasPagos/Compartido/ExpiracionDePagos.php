<?php

namespace App\Modules\AgendaVisitasPagos\Compartido;

use App\Models\Pago;
use App\Services\StripeService;
use Illuminate\Support\Facades\Log;

/**
 * Revisa los pagos con tarjeta que se quedaron PENDIENTES (el cliente abrió Stripe y no terminó) y los cierra:
 *  - Stripe dice que se pagó            -> se confirma (comprobante incluido), como si hubiera llegado el webhook.
 *  - Stripe dice que la sesión venció   -> EXPIRADO.
 *  - No tiene sesión de Stripe          -> EXPIRADO (nunca llegó a abrirse).
 *  - La sesión sigue abierta, o Stripe no responde -> no se toca (se vuelve a intentar en la próxima revisión).
 * Nunca borra nada.
 */
class ExpiracionDePagos
{
    public const HORAS = 24;

    public const CONFIRMADO = 'confirmado';
    public const EXPIRADO = 'expirado';
    public const SIN_CAMBIO = 'sin_cambio';

    public function __construct(private StripeService $stripe, private PagoConTarjeta $tarjeta)
    {
    }

    /** Pagos con tarjeta pendientes con más de $horas horas, del contrato indicado o de todos. */
    public static function candidatos(int $horas = self::HORAS, ?int $idcontrato = null)
    {
        return Pago::query()
            ->where('metodo', Pago::TARJETA)
            ->where('estado', Pago::PENDIENTE)
            ->where('fechapago', '<', AgendaDeVisitas::ahora()->subHours($horas)->toDateTimeString())
            ->when($idcontrato, fn ($q) => $q->where('idcontrato', $idcontrato))
            ->orderBy('idpago');
    }

    public function revisar(Pago $pago, bool $simular = false): string
    {
        if ($pago->estado !== Pago::PENDIENTE || $pago->metodo !== Pago::TARJETA) {
            return self::SIN_CAMBIO;
        }

        if (! $pago->stripe_session_id) {
            if (! $simular) {
                $this->tarjeta->expirar($pago, 'nunca se abrió el checkout de Stripe');
            }

            return self::EXPIRADO;
        }

        try {
            $sesion = $this->stripe->obtenerSesion($pago->stripe_session_id);
        } catch (\Throwable $error) {
            Log::warning("No se pudo consultar a Stripe el pago pendiente #{$pago->idpago}: ".$error->getMessage());

            return self::SIN_CAMBIO;
        }

        if (($sesion['payment_status'] ?? null) === 'paid') {
            if (! $simular) {
                $this->tarjeta->confirmar($pago, $sesion);
            }

            return self::CONFIRMADO;
        }

        if (($sesion['status'] ?? null) === 'expired') {
            if (! $simular) {
                $this->tarjeta->expirar($pago);
            }

            return self::EXPIRADO;
        }

        return self::SIN_CAMBIO;
    }
}
