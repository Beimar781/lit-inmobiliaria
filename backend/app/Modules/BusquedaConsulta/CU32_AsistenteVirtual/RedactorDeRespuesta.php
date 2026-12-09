<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

use App\Modules\ReportesAdministracion\CU20_GenerarReportes\ServicioDeIa;

/**
 * CU32: la IA redacta la respuesta con los datos públicos que el sistema le entrega. La salida se limpia y se
 * comprueba; si no es confiable se devuelve null y se usa la plantilla fija.
 */
class RedactorDeRespuesta
{
    private const MAXIMO = 350;

    private const MINIMO = 15;

    /** La oración se cierra (puede seguir un emoji). */
    private const CIERRE = '/[.!?…:]["”»\')\]]*[\s\p{So}\p{Sk}\x{FE0F}\x{200D}]*$/u';

    /** Formas de voseo habituales: el sistema trata de "tú". Con tilde, así que "pasa" o "mira" no coinciden. */
    private const VOSEO = '/(?<!\p{L})(vos|sos|tenés|querés|podés|sabés|buscás|necesitás|preferís|mirá|pasá|vení|andá|encontrá|conocé|agendá|'
        . 'pasame|contame|decime|avisame|escribime|escribinos|contactame|contactanos|visitanos|llamanos|consultanos|fijate|animate|acercate)(?!\p{L})/iu';

    private const PUBLICOS = ['titulo', 'precio', 'zona', 'sector', 'tipo', 'operacion', 'dormitorios', 'banos', 'superficie'];

    public function __construct(
        private readonly ServicioDeIa $ia,
        private readonly CatalogoDelAsistente $catalogo,
    ) {
    }

    /** @param string $plantilla la respuesta fija que correspondería: le dice a la IA qué situación está contando */
    public function redactar(string $intencion, Preferencias $preferencias, array $tarjetas, string $plantilla): ?string
    {
        $datos = [
            'intencion' => $intencion,
            'situacion' => $plantilla,
            'preferencias' => (object) $preferencias->aArreglo(),
            'propiedades' => array_map(fn (array $t) => array_intersect_key($t, array_flip(self::PUBLICOS)), $tarjetas),
        ];

        $texto = $this->ia->redactar(
            'Eres el asistente virtual de una inmobiliaria de Santa Cruz de la Sierra. Responde en español neutro, tratando siempre de "tú", '
            . 'sin voseo (nunca "vos", "tenés", "pasá", "vení") ni modismos argentinos. Tono cordial y breve: máximo 2 o 3 frases completas '
            . 'y 350 caracteres, destacando lo más relevante de las propiedades recibidas. Respeta la situación indicada. '
            . 'Usa ÚNICAMENTE los datos recibidos: no inventes propiedades, precios, zonas ni características. Sin enlaces, sin HTML y sin listas.',
            $datos,
        );

        return $texto === null ? null : $this->sanear($texto, $datos);
    }

    private function sanear(string $texto, array $datos): ?string
    {
        $texto = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#isu', ' ', $texto);
        $texto = strip_tags($texto);
        $texto = preg_replace('#\[([^\]]*)\]\([^)]*\)#u', '$1', $texto);                  // enlaces en formato Markdown
        $texto = preg_replace('#(https?://|www\.)\S+#iu', '', $texto);
        $texto = preg_replace('/[^\s@]+@[^\s@]+\.[^\s@]+/u', '', $texto);
        $texto = trim(preg_replace('/\s+/u', ' ', str_replace(['**', '*', '`'], '', $texto)));

        // Cortado, demasiado largo o con voseo: no se muestra.
        if (mb_strlen($texto) < self::MINIMO || mb_strlen($texto) > self::MAXIMO
            || ! preg_match(self::CIERRE, $texto) || preg_match(self::VOSEO, $texto)) {
            return null;
        }

        return $this->soloCifrasConocidas($texto, $datos) && $this->soloZonasConocidas($texto, $datos) ? $texto : null;
    }

    /** Ninguna cifra que no esté en los datos (precios, dormitorios, superficies...). */
    private function soloCifrasConocidas(string $texto, array $datos): bool
    {
        $conocidas = $this->cifras(json_encode($datos, JSON_UNESCAPED_UNICODE));
        $conocidas[] = (float) count($datos['propiedades']);

        return array_diff($this->cifras($texto), $conocidas) === [];
    }

    /** @return float[] */
    private function cifras(string $texto): array
    {
        $texto = preg_replace('/(?<=\d)[.,](?=\d{3}(?!\d))/', '', $texto);
        preg_match_all('/(\d+(?:[.,]\d+)?)(\s*mil\b)?/u', $texto, $m, PREG_SET_ORDER);

        return array_map(fn ($x) => (float) str_replace(',', '.', $x[1]) * (isset($x[2]) ? 1000 : 1), $m);
    }

    /** Ninguna zona real que no sea de las propiedades recibidas o de lo que pidió la persona. */
    private function soloZonasConocidas(string $texto, array $datos): bool
    {
        $conocidas = Texto::normalizar(json_encode([$datos['propiedades'], $datos['preferencias']], JSON_UNESCAPED_UNICODE));
        $texto = Texto::normalizar($texto);

        foreach ($this->catalogo->zonas() as $zona) {
            $zona = Texto::normalizar($zona);
            if (preg_match('/(?<![\p{L}\d])' . preg_quote($zona, '/') . '(?![\p{L}\d])/u', $texto) && ! str_contains($conocidas, $zona)) {
                return false;
            }
        }

        return true;
    }
}
