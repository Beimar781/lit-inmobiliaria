<?php

namespace App\Modules\ReportesAdministracion\CU20_GenerarReportes;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Implementación con la API de Google Gemini (cliente HTTP de Laravel). La llave solo viene del .env y nunca se registra. */
class ServicioGemini implements ServicioDeIa
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function disponible(): bool
    {
        return filled(config('services.ia.key'));
    }

    public function interpretar(string $solicitud, array $tiposPermitidos): ?array
    {
        $texto = $this->generar(InterpretadorDeSolicitud::instruccion($tiposPermitidos), $solicitud, true);
        $datos = $texto === null ? null : json_decode($texto, true);

        return is_array($datos) ? $datos : null;
    }

    public function resumir(array $datosAgregados): ?string
    {
        $instruccion = 'Eres un analista de una inmobiliaria. Redacta en español, en un solo párrafo de máximo 3 frases, un resumen '
            . 'claro de las cifras de un reporte. Usa ÚNICAMENTE las cifras recibidas; no inventes datos ni nombres.';

        return $this->generar($instruccion, json_encode($datosAgregados, JSON_UNESCAPED_UNICODE), false);
    }

    public function generarJson(string $instrucciones, string $entrada): ?array
    {
        $texto = $this->generar($instrucciones, $entrada, true);
        $datos = $texto === null ? null : json_decode($texto, true);

        return is_array($datos) ? $datos : null;
    }

    public function redactar(string $instrucciones, array $datos): ?string
    {
        return $this->generar($instrucciones, json_encode($datos, JSON_UNESCAPED_UNICODE), false);
    }

    private function generar(string $instruccion, string $contenido, bool $json): ?string
    {
        if (! $this->disponible()) {
            return null;
        }

        try {
            $respuesta = Http::timeout((int) config('services.ia.timeout', 15))
                // Con la cuota gratuita Gemini responde 429/503 a ratos: se reintenta UNA vez tras una pausa corta (otros errores, no).
                ->retry(2, 400, fn ($excepcion) => in_array($excepcion instanceof RequestException ? $excepcion->response?->status() : null, [429, 503], true), throw: false)
                ->withHeaders(['x-goog-api-key' => config('services.ia.key')]) // en la cabecera, no en la URL
                ->acceptJson()
                ->post(self::URL . config('services.ia.modelo') . ':generateContent', [
                    'systemInstruction' => ['parts' => [['text' => $instruccion]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $contenido]]]],
                    'generationConfig' => array_filter([
                        'temperature' => 0,
                        'responseMimeType' => $json ? 'application/json' : null,
                    ], fn ($v) => $v !== null),
                ]);
        } catch (\Throwable $e) {
            Log::warning('IA: el servicio no respondió (' . class_basename($e) . ').');

            return null;
        }

        if ($respuesta->failed()) {
            Log::warning('IA: error HTTP ' . $respuesta->status() . '.');

            return null;
        }

        return $this->leerTexto($respuesta->json());
    }

    /**
     * El texto completo de la respuesta. Gemini puede repartirlo en varias partes (se unen tal cual, sin las de
     * razonamiento) y si no termina por sí mismo (límite de tokens, filtro de seguridad...) está cortado: no sirve.
     */
    private function leerTexto(mixed $datos): ?string
    {
        $motivo = data_get($datos, 'candidates.0.finishReason');
        if ($motivo !== null && $motivo !== 'STOP') {
            Log::warning('IA: respuesta incompleta (' . $motivo . ').');

            return null;
        }

        $texto = trim(collect(data_get($datos, 'candidates.0.content.parts', []))
            ->reject(fn ($parte) => ! empty($parte['thought']))
            ->pluck('text')->filter(fn ($trozo) => is_string($trozo))->implode(''));

        return $texto === '' ? null : $texto;
    }
}