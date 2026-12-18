<?php

namespace App\Modules\AgendaVisitasPagos\Compartido;

use App\Models\Contrato;

/**
 * Cuánto se sugiere pagar con tarjeta. La cuota mensual sale del cronograma del contrato (CronogramaDeAlquiler:
 * monto del contrato / número de cuotas); solo existe en contratos de Alquiler con fechas. Venta y Anticrético no tienen cuotas:
 * ahí solo hay saldo.
 *
 *  - cuota: la cuota mensual normal (null si el contrato no tiene cronograma).
 *  - sugerido: lo que falta de la próxima cuota sin pagar (si ya se pagó una parte, solo el resto), nunca más que el saldo.
 *    En la última cuota, o si el saldo es menor, es el saldo.
 *  - saldo: lo que falta del contrato.
 * Es solo una sugerencia para llenar el campo: el servidor valida el monto que llegue (mínimo y saldo) como siempre.
 */
class CuotaSugerida
{
    /** @return array{cuota: ?float, sugerido: float, saldo: float} */
    public static function para(Contrato $contrato): array
    {
        $saldo = $contrato->saldoUsd();
        $cuotas = CronogramaDeAlquiler::cuotas($contrato);
        $proxima = CronogramaDeAlquiler::proxima($cuotas);

        if ($proxima === null) {
            return ['cuota' => null, 'sugerido' => $saldo, 'saldo' => $saldo];
        }

        return [
            'cuota' => (float) $proxima['monto'],
            'sugerido' => round(min((float) $proxima['falta'], $saldo), 2),
            'saldo' => $saldo,
        ];
    }
}
