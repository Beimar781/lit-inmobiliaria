<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

use App\Models\MensajeAsistente;
use App\Modules\ReportesAdministracion\CU20_GenerarReportes\ServicioDeIa;
use Illuminate\Contracts\Session\Session;

/**
 * CU32: dirige cada mensaje: interpreta, une las preferencias con las de la conversación, busca (siempre el sistema),
 * arma la respuesta y deja registrada la conversación.
 * La IA solo interpreta y redacta; si no está disponible, falla o se llegó al tope del día, responde el motor básico.
 */
class OrquestadorDelAsistente
{
    public function __construct(
        private readonly InterpretadorBasico $basico,
        private readonly BuscadorRecomendador $buscador,
        private readonly ConversacionService $conversaciones,
        private readonly InterpretadorConIa $conIa,
        private readonly RedactorDeRespuesta $redactor,
        private readonly ServicioDeIa $ia,
    ) {
    }

    /** @return array{respuesta: string, propiedades: array, sugerencias: string[], preferencias: array, intencion: string, origen: string} */
    public function responder(Session $sesion, string $mensaje): array
    {
        $conversacion = $this->conversaciones->obtenerOCrear($sesion);
        $anteriores = $this->conversaciones->preferencias($conversacion);
        $intencion = $this->basico->interpretar($mensaje);
        $usarIa = $this->puedeUsarIa();
        $conIa = false;

        // Lo que el motor básico ya marca como privado, fuera de tema o reinicio no se envía a la IA.
        if ($usarIa && ! $intencion->estaBloqueada() && $intencion->tipo !== Intencion::REINICIAR) {
            $interpretada = $this->conIa->interpretar($mensaje, $anteriores, $intencion);
            if ($interpretada !== null) {
                $intencion = $interpretada;
                $conIa = true;
            } else {
                $usarIa = false; // si no respondió, no se la vuelve a esperar para redactar
            }
        }

        [$texto, $propiedades, $sugerencias, $preferencias] = $this->resolver($intencion, $anteriores);

        if ($usarIa && $propiedades !== []) {
            $redactado = $this->redactor->redactar($intencion->tipo, $preferencias, $propiedades, $texto);
            // Si la redacción no sirve se muestra la plantilla fija, y la respuesta cuenta como del modo básico.
            $conIa = $redactado !== null;
            $texto = $redactado ?? $texto;
        }

        $origen = $conIa ? MensajeAsistente::ORIGEN_IA : MensajeAsistente::ORIGEN_BASICO;

        $this->conversaciones->registrar($conversacion, MensajeAsistente::EMISOR_USUARIO, $mensaje);
        $this->conversaciones->guardar($conversacion, $preferencias, $intencion->preferencias->zona);
        $this->conversaciones->registrar($conversacion, MensajeAsistente::EMISOR_ASISTENTE, $texto, array_column($propiedades, 'id'), $origen);

        return [
            'respuesta' => $texto,
            'propiedades' => $propiedades,
            'sugerencias' => $sugerencias,
            'preferencias' => $preferencias->aArreglo(),
            'intencion' => $intencion->tipo,
            'origen' => $origen,
        ];
    }

    /** Hay llave y no se llegó al tope diario de respuestas con IA. */
    private function puedeUsarIa(): bool
    {
        return $this->ia->disponible()
            && MensajeAsistente::where('origen', MensajeAsistente::ORIGEN_IA)->where('fecha', '>=', now()->startOfDay())->count()
                < (int) config('asistente.limite_diario_ia');
    }

    /** @return array{0: string, 1: array, 2: string[], 3: Preferencias} [texto, tarjetas, sugerencias, preferencias que quedan] */
    private function resolver(Intencion $intencion, Preferencias $anteriores): array
    {
        $fijo = match ($intencion->tipo) {
            Intencion::SALUDO => Plantillas::SALUDO,
            Intencion::AYUDA => Plantillas::AYUDA,
            Intencion::AGRADECIMIENTO => Plantillas::AGRADECIMIENTO,
            Intencion::NO_ENTENDIDO => Plantillas::NO_ENTENDIDO,
            Intencion::FUERA_DE_TEMA, Intencion::DATOS_PRIVADOS => Plantillas::SOLO_PROPIEDADES,
            default => null,
        };

        if ($fijo !== null) {
            return [$fijo, [], Plantillas::INICIALES, $anteriores];
        }
        if ($intencion->tipo === Intencion::REINICIAR) {
            return [Plantillas::REINICIO, [], Plantillas::INICIALES, new Preferencias()];
        }

        $preferencias = $anteriores->sin(...$intencion->quitar)->combinar($intencion->preferencias);
        $dias = (string) config('asistente.dias_novedades');

        // Novedades y rebajas se filtran solo con lo que se pide en este mensaje (no con la memoria).
        if ($intencion->tipo === Intencion::NOVEDADES) {
            $r = $this->buscador->novedades($intencion->preferencias);
            $texto = $r['propiedades'] === []
                ? Plantillas::SIN_NINGUNA
                : str_replace('{dias}', $dias, $r['sinNovedades'] ? Plantillas::SIN_NOVEDADES : Plantillas::NOVEDADES);
        } elseif ($intencion->tipo === Intencion::REBAJAS) {
            $r = $this->buscador->rebajas($intencion->preferencias);
            $texto = $r['propiedades'] === [] ? Plantillas::SIN_REBAJAS : Plantillas::REBAJAS;
        } else {
            $r = $this->buscador->buscar($preferencias, $intencion->tipo === Intencion::MAS_BARATA);
            $texto = match (true) {
                $r['propiedades'] === [] => Plantillas::SIN_NINGUNA,
                $r['alternativas'] => Plantillas::ALTERNATIVAS,
                default => str_replace('{n}', (string) count($r['propiedades']), Plantillas::RESULTADOS),
            };
        }

        return [$texto, $r['propiedades'], $r['propiedades'] === [] ? Plantillas::SIN_RESULTADOS : Plantillas::CON_RESULTADOS, $preferencias];
    }
}
