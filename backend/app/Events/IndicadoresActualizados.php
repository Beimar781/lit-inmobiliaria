<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Aviso de que algo que alimenta el panel de indicadores (CU33) cambió.
 *
 * Solo dice QUÉ tipo de cambio fue y DE QUÉ agente; nunca lleva cifras ni datos de clientes. El navegador, al recibirlo,
 * pide las cifras por la ruta normal (GET /indicadores/datos), que aplica los permisos del rol.
 */
class IndicadoresActualizados implements ShouldBroadcastNow
{
    use Dispatchable;

    /** Tipos que el Asistente Administrativo también ve (solo lo financiero). */
    public const FINANCIEROS = ['pago', 'contrato'];

    /** Se emite solo cuando el cambio ya quedó guardado. */
    public bool $afterCommit = true;

    public function __construct(public string $tipo, public ?int $idAgente = null, public int $marca = 0)
    {
        $this->marca = $marca ?: (int) round(microtime(true) * 1000);
    }

    /** @return array<int, Channel> */
    public function broadcastOn(): array
    {
        $canales = [new PrivateChannel('indicadores.admin')];

        if ($this->idAgente) {
            $canales[] = new PrivateChannel('indicadores.agente.'.$this->idAgente);
        }
        if (in_array($this->tipo, self::FINANCIEROS, true)) {
            $canales[] = new PrivateChannel('indicadores.asistente');
        }

        return $canales;
    }

    public function broadcastAs(): string
    {
        return 'indicadores.actualizados';
    }

    /** @return array{tipo: string, idAgente: int|null, marca: int} */
    public function broadcastWith(): array
    {
        return ['tipo' => $this->tipo, 'idAgente' => $this->idAgente, 'marca' => $this->marca];
    }
}
