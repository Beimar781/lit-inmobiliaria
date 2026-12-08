<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

/** CU32: utilidades de texto (comparar sin acentos y quitar datos personales antes de guardar o de enviar a la IA). */
final class Texto
{
    public const OMITIDO = '[dato omitido]';

    /** Minúsculas, sin acentos y con un solo espacio entre palabras. */
    public static function normalizar(string $texto): string
    {
        $texto = strtr(mb_strtolower($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);

        return trim(preg_replace('/\s+/u', ' ', $texto));
    }

    /** Sin HTML y sin correos, teléfonos ni el nombre que la persona diga de sí misma. */
    public static function sinDatosPersonales(string $texto): string
    {
        $texto = strip_tags($texto);
        $texto = preg_replace('/[^\s@]+@[^\s@]+\.[^\s@]+/u', self::OMITIDO, $texto);
        // Teléfonos de Bolivia (7 u 8 dígitos, con o sin +591). No toca cifras con separador de miles.
        $texto = preg_replace('/(?<![\d.,])(?:\+?591[\s-]?)?(?:[67]\d{3}[\s-]?\d{4}|[234][\s-]?\d{2}[\s-]?\d{4})(?!\d|[.,]\d)/u', self::OMITIDO, $texto);
        $texto = preg_replace('/\b((?i:me llamo|mi nombre es))\s+\p{L}+(?:\s+\p{Lu}\p{L}+){0,3}/u', '$1 ' . self::OMITIDO, $texto);

        return trim($texto);
    }
}
