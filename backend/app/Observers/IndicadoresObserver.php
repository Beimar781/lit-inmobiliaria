<?php

namespace App\Observers;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Conversacion;
use App\Models\Interes;
use App\Models\MensajeAsistente;
use App\Models\Pago;
use App\Models\Propiedad;
use App\Models\Resena;
use App\Models\Visita;
use App\Services\EmisorDeIndicadores;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Database\Eloquent\Model;

/**
 * Un único observador para todos los modelos que alimentan el panel de indicadores (CU33).
 * Corre después de confirmar la transacción y solo reacciona a columnas que el panel realmente usa.
 */
class IndicadoresObserver implements ShouldHandleEventsAfterCommit
{
    /** Columnas de cada modelo que, al cambiar, modifican alguna cifra o gráfico. */
    private const RELEVANTES = [
        Propiedad::class => ['estadopropiedad', 'idusuario', 'tipopropiedad', 'sector', 'titulo'],
        Contrato::class => ['estado', 'fechainicio', 'fechafin', 'idpropiedad'],
        Visita::class => ['estado', 'fecha', 'idpropiedad'],
        Cliente::class => ['estadoseguimiento', 'idusuario', 'fecharegistro'],
    ];

    public function created(Model $modelo): void
    {
        $this->avisar($modelo, 'created');
    }

    public function updated(Model $modelo): void
    {
        $this->avisar($modelo, 'updated');
    }

    public function deleted(Model $modelo): void
    {
        $this->avisar($modelo, 'deleted');
    }

    private function avisar(Model $m, string $accion): void
    {
        if ($m instanceof Pago) {
            // Solo cuentan los pagos PAGADOS: entra, sale o cambia uno que lo está.
            $eraPagado = $accion === 'created' ? false : ($m->wasChanged('estado') ? $m->getOriginal('estado') === Pago::PAGADO : $m->estado === Pago::PAGADO);
            $esPagado = $m->estado === Pago::PAGADO;
            if ($accion === 'deleted' ? $esPagado : ($esPagado || $eraPagado)) {
                EmisorDeIndicadores::avisar('pago', $this->agenteDeContrato($m->contrato));
            }

            return;
        }

        if ($accion === 'updated' && isset(self::RELEVANTES[$m::class]) && ! $m->wasChanged(self::RELEVANTES[$m::class])) {
            return;
        }

        match (true) {
            $m instanceof Contrato => EmisorDeIndicadores::avisar('contrato', $this->agenteDePropiedad($m->propiedad)),
            $m instanceof Propiedad => $this->propiedad($m, $accion),
            $m instanceof Visita => EmisorDeIndicadores::avisar('visita', $this->agenteDePropiedad($m->propiedad)),
            $m instanceof Cliente => $this->cliente($m, $accion),
            $m instanceof Interes => EmisorDeIndicadores::avisar('interes', $this->agenteDePropiedad($m->propiedad)),
            $m instanceof Resena => EmisorDeIndicadores::avisar('resena', $this->agenteDePropiedad($m->propiedad)),
            $m instanceof Conversacion => $accion === 'created' ? EmisorDeIndicadores::avisar('consulta') : null,
            $m instanceof MensajeAsistente => $accion === 'created' && $m->emisor === MensajeAsistente::EMISOR_USUARIO ? EmisorDeIndicadores::avisar('consulta') : null,
            default => null,
        };
    }

    private function propiedad(Propiedad $p, string $accion): void
    {
        $tipo = 'propiedad';
        if ($accion === 'updated' && $p->wasChanged('estadopropiedad')) {
            $tipo = match ($p->estadopropiedad) {
                Propiedad::VENDIDO => 'venta',
                Propiedad::ALQUILADO => 'alquiler',
                default => 'propiedad',
            };
        }

        EmisorDeIndicadores::avisar($tipo, $p->idusuario ? (int) $p->idusuario : null);

        // Si la propiedad cambió de agente, el agente anterior también debe enterarse.
        if ($accion === 'updated' && $p->wasChanged('idusuario') && $p->getOriginal('idusuario')) {
            EmisorDeIndicadores::avisar($tipo, (int) $p->getOriginal('idusuario'));
        }
    }

    private function cliente(Cliente $c, string $accion): void
    {
        EmisorDeIndicadores::avisar('prospecto', $c->idusuario ? (int) $c->idusuario : null);

        if ($accion === 'updated' && $c->wasChanged('idusuario') && $c->getOriginal('idusuario')) {
            EmisorDeIndicadores::avisar('prospecto', (int) $c->getOriginal('idusuario'));
        }
    }

    private function agenteDePropiedad(?Propiedad $propiedad): ?int
    {
        return $propiedad?->idusuario ? (int) $propiedad->idusuario : null;
    }

    private function agenteDeContrato(?Contrato $contrato): ?int
    {
        return $this->agenteDePropiedad($contrato?->propiedad);
    }
}
