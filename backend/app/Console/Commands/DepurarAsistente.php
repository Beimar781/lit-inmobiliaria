<?php

namespace App\Console\Commands;

use App\Models\Conversacion;
use Illuminate\Console\Command;

/** CU32: borra las conversaciones antiguas del asistente (sus mensajes caen por la cascada de la base). */
class DepurarAsistente extends Command
{
    protected $signature = 'asistente:depurar';

    protected $description = 'Borra las conversaciones del asistente virtual más antiguas que el plazo de conservación';

    public function handle(): int
    {
        $dias = (int) config('asistente.dias_conservacion');
        $borradas = Conversacion::where('fechaultima', '<', now()->subDays($dias))->delete();

        $this->info("Conversaciones borradas (sin actividad hace más de {$dias} días): {$borradas}");

        return self::SUCCESS;
    }
}
