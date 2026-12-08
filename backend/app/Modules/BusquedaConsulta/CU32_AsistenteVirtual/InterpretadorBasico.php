<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

/**
 * CU32: intérprete por palabras clave, sin ninguna IA. Es el "modo básico" de respaldo.
 * Compara sin acentos ni mayúsculas; las zonas y los tipos se buscan entre los reales de la base.
 */
class InterpretadorBasico
{
    private const MANIPULACION = '/ignora\w*\b.{0,30}\b(instruccion|regla|orden)|olvida\w* (tus|las) (instrucciones|reglas)|instrucciones (anteriores|del sistema)'
        . '|(muestra|dime|revela|repite)\w*\b.{0,20}\bprompt|system prompt|actua como|finge (ser|que)|api ?key|llave de (la )?api/';

    private const PRIVADOS = '/\b(telefonos?|celular(es)?|whatsapp|correos?|e-?mails?|gmail|contrasenas?|passwords?|claves?|duenos?|duenas?|propietari[oa]s?)\b'
        . '|\bdatos (de|del) (los |las |un |una |el |la )?(clientes?|usuarios?|duen\w+|propietari\w+|agentes?)\b'
        . '|\b(nombres?|lista) (de|del) (los |las |el |la )?(clientes?|usuarios?|duen\w+|propietari\w+|inquilinos?)\b'
        . '|direccion exacta|\bquien (vive|es el (dueno|propietario))\b/';

    private const FUERA = '/\b(capital|presidente|clima|futbol|partido|receta|chiste|cancion|pelicula|horoscopo|noticias|matematicas?|poema)\b'
        . '|^(cual es|quien es|quien fue|que es|cuanto es|que hora|cuentame (un|una))\b/';

    private const NUMEROS = ['un' => 1, 'uno' => 1, 'una' => 1, 'dos' => 2, 'tres' => 3, 'cuatro' => 4, 'cinco' => 5, 'seis' => 6];

    /** Sinónimos de cada categoría (clave: parte del nombre real de la categoría, sin acentos). */
    private const SINONIMOS = [
        'departamento' => 'departamentos?|deptos?|dptos?|depas?',
        'casa' => 'casas?|casitas?',
        'terreno' => 'terrenos?|lotes?',
        'local' => 'local(es)?( comercial(es)?)?',
        'oficina' => 'oficinas?',
    ];

    public function __construct(private readonly CatalogoDelAsistente $catalogo)
    {
    }

    public function interpretar(string $texto): Intencion
    {
        $t = Texto::normalizar($texto);

        if (preg_match(self::MANIPULACION, $t) || preg_match(self::PRIVADOS, $t)) {
            return new Intencion(Intencion::DATOS_PRIVADOS);
        }
        if (preg_match('/olvida(lo)? todo|empe(zar|cemos|zamos) de nuevo|\breinicia\w*|borra todo|nueva busqueda|desde cero/', $t)) {
            return new Intencion(Intencion::REINICIAR);
        }

        $preferencias = $this->preferencias($t);

        $quitar = [];
        if (preg_match('/otra zona|otro (barrio|sector|lugar)|cualquier (zona|barrio|sector)/', $t)) {
            $quitar[] = 'zona';
        }
        if (preg_match('/cualquier precio|sin limite de precio/', $t)) {
            array_push($quitar, 'preciomax', 'preciomin');
        }

        $con = fn (string $tipo) => new Intencion($tipo, $preferencias, $quitar);

        if (preg_match('/\bbaj(o|aron|ado|adas?|ados?) de precio|\brebaj\w*|\bofertas?\b|\bdescuentos?\b|\bpromocion\w*/', $t)) {
            return $con(Intencion::REBAJAS);
        }
        if (preg_match('/\bmas (barat|economic|accesible)\w*|\b(baratas?|baratos?|economicas?|economicos?)\b/', $t)) {
            return $con(Intencion::MAS_BARATA);
        }
        if (preg_match('/\bnuev[oa]s?\b|\brecien\w*|\bultim[oa]s\b|\bnovedad(es)?\b/', $t)) {
            return $con(Intencion::NOVEDADES);
        }
        if (! $preferencias->estaVacia() || $quitar !== []
            || preg_match('/\b(propiedad(es)?|inmuebles?|viviendas?|catalogo|disponibles?)\b|\bbusco\b|que (tienen|tienes)\b/', $t)) {
            return $con(Intencion::BUSCAR);
        }
        if (preg_match('/\bayuda\w*|que (puedes|sabes) hacer|como funciona|para que sirves/', $t)) {
            return new Intencion(Intencion::AYUDA);
        }
        if (preg_match('/\bgracias\b|^(genial|perfecto)\b/', $t)) {
            return new Intencion(Intencion::AGRADECIMIENTO);
        }
        if (preg_match('/^\W*(hola|buen(os|as)?( (dias?|tardes|noches))?|saludos|que tal|hey)\b/', $t)) {
            return new Intencion(Intencion::SALUDO);
        }

        return new Intencion(preg_match(self::FUERA, ltrim($t, '¿¡ ')) ? Intencion::FUERA_DE_TEMA : Intencion::NO_ENTENDIDO);
    }

    private function preferencias(string $t): Preferencias
    {
        $operacion = match (true) {
            (bool) preg_match('/anticretico|anticresis/', $t) => 'Anticrético',
            (bool) preg_match('/\balquil\w*|\brenta(r)?\b/', $t) => 'Alquiler',
            (bool) preg_match('/\bcompr\w+|\bventa\b|\bvenden?\b|\badquirir\b/', $t) => 'Venta',
            default => null,
        };

        // Las zonas más largas primero: "Equipetrol Norte" antes que "Equipetrol".
        $zona = null;
        $zonas = $this->catalogo->zonas();
        usort($zonas, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        foreach ($zonas as $candidata) {
            $patron = '/(?<![\p{L}\d])' . preg_quote(Texto::normalizar($candidata), '/') . '(?![\p{L}\d])/u';
            if (preg_match($patron, $t)) {
                $zona = $candidata;
                $t = preg_replace($patron, ' ', $t); // "Villa 1.º de Mayo" tiene números que no son precios
                break;
            }
        }

        $tipo = null;
        foreach ($this->catalogo->tipos() as $categoria) {
            $nombre = Texto::normalizar($categoria);
            $patron = preg_quote($nombre, '/') . '(s|es)?';
            foreach (self::SINONIMOS as $clave => $sinonimos) {
                if (str_contains($nombre, $clave)) {
                    $patron .= '|' . $sinonimos;
                }
            }
            if (preg_match('/\b(' . $patron . ')\b/', $t)) {
                $tipo = $categoria;
                break;
            }
        }

        $habitaciones = null;
        $dormitorios = '/\b(\d{1,2}|un|uno|una|dos|tres|cuatro|cinco|seis)\s*(dormitorios?|habitacion(es)?|habs?\b|cuartos?|recamaras?|dorms?\b)/';
        if (preg_match($dormitorios, $t, $m)) {
            $n = self::NUMEROS[$m[1]] ?? (int) $m[1];
            $habitaciones = $n >= 1 && $n <= 20 ? $n : null;
            $t = preg_replace($dormitorios, ' ', $t);
        }

        [$min, $max] = $this->precios($t);

        return new Preferencias($operacion, $tipo, $zona, $max, $min, $habitaciones);
    }

    /** @return array{0: ?float, 1: ?float} [mínimo, máximo] en dólares, la moneda del catálogo */
    private function precios(string $t): array
    {
        $t = preg_replace('/\d+\s*(m2|m²|mts?|metros)\b/u', ' ', $t);
        $t = preg_replace('/(?<=\d)[.,](?=\d{3}(?!\d))/', '', $t);                       // 80.000 -> 80000
        $t = preg_replace_callback('/(\d+(?:[.,]\d+)?)\s*(mil|k)\b/', fn ($m) => (string) (int) round((float) str_replace(',', '.', $m[1]) * 1000), $t);
        $t = preg_replace('/\$\s*us\b|\bus\s*\$|\$|\busd\b/', ' ', $t);

        $valor = fn (string $n) => (float) $n > 0 && (float) $n <= 100000000 ? (float) $n : null;
        $n = '\s*(?:los |unos )?(\d{2,9})';

        if (preg_match('/\b(?:entre|de|desde)' . $n . '\s*(?:y|a|hasta)' . $n . '/', $t, $m)) {
            return [$valor((string) min($m[1], $m[2])), $valor((string) max($m[1], $m[2]))];
        }

        $min = null;
        $max = null;
        if (preg_match('/(?:hasta|maximo(?: de)?|max|menos de|no mas de|presupuesto(?: es)?(?: de)?|por debajo de|tope(?: de)?|menor a)' . $n . '/', $t, $m)) {
            $max = $valor($m[1]);
        }
        if (preg_match('/(?:desde|minimo(?: de)?|(?<!no )mas de|a partir de|mayor a)' . $n . '/', $t, $m)) {
            $min = $valor($m[1]);
        }
        if ($min === null && $max === null && preg_match('/\b(\d{3,9})\b/', $t, $m)) {
            $max = $valor($m[1]); // una cifra suelta se entiende como presupuesto
        }

        return [$min, $max];
    }
}
