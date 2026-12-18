<?php

namespace App\Console\Commands;

use App\Models\Pago;
use App\Modules\AgendaVisitasPagos\Compartido\ExpiracionDePagos;
use Illuminate\Console\Command;

/**
 * Cierra los pagos con tarjeta que se quedaron PENDIENTES (checkout de Stripe abandonado): consulta a Stripe y los pasa a
 * EXPIRADO (o los confirma si en realidad sí se pagaron). No borra nada. Se programa cada hora.
 *
 * Para un pago puntual ya existente:  php artisan pagos:expirar-pendientes --id=15 --simular   (solo muestra qué haría)
 *                                      php artisan pagos:expirar-pendientes --id=15
 */
class ExpirarPagosPendientes extends Command
{
    protected $signature = 'pagos:expirar-pendientes
        {--horas=24 : Antigüedad mínima del pago pendiente}
        {--id= : Revisar solo este pago (ignora la antigüedad; sigue consultando a Stripe)}
        {--simular : Muestra lo que haría sin cambiar nada}';

    protected $description = 'Marca como EXPIRADOS los pagos con tarjeta pendientes cuyo checkout de Stripe venció, consultando a Stripe antes';

    public function handle(ExpiracionDePagos $expiracion): int
    {
        $simular = (bool) $this->option('simular');

        if ($this->option('id') !== null) {
            $pago = ctype_digit((string) $this->option('id')) ? Pago::find((int) $this->option('id')) : null;
            if (! $pago) {
                $this->error('No existe un pago con ese id.');

                return self::FAILURE;
            }
            $pagos = collect([$pago]);
        } else {
            $pagos = ExpiracionDePagos::candidatos((int) $this->option('horas'))->get();
        }

        $conteo = [ExpiracionDePagos::EXPIRADO => 0, ExpiracionDePagos::CONFIRMADO => 0, ExpiracionDePagos::SIN_CAMBIO => 0];
        foreach ($pagos as $pago) {
            $resultado = $expiracion->revisar($pago, $simular);
            $conteo[$resultado]++;
            $this->line("Pago #{$pago->idpago} (contrato #{$pago->idcontrato}, USD ".number_format((float) $pago->montousd, 2).'): '.$resultado.($simular ? ' (simulación)' : ''));
        }

        $this->info(($simular ? 'Simulación. ' : '')."Revisados: {$pagos->count()} · expirados: {$conteo[ExpiracionDePagos::EXPIRADO]} · confirmados: {$conteo[ExpiracionDePagos::CONFIRMADO]} · sin cambio: {$conteo[ExpiracionDePagos::SIN_CAMBIO]}");

        return self::SUCCESS;
    }
}
