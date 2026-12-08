<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

/** CU32: qué quiere el visitante con su mensaje y qué preferencias trae. */
final class Intencion
{
    public const SALUDO = 'SALUDO';
    public const AYUDA = 'AYUDA';
    public const AGRADECIMIENTO = 'AGRADECIMIENTO';
    public const BUSCAR = 'BUSCAR';
    public const NOVEDADES = 'NOVEDADES';
    public const REBAJAS = 'REBAJAS';
    public const MAS_BARATA = 'MAS_BARATA';
    public const REINICIAR = 'REINICIAR';
    public const FUERA_DE_TEMA = 'FUERA_DE_TEMA';
    public const DATOS_PRIVADOS = 'DATOS_PRIVADOS';
    public const NO_ENTENDIDO = 'NO_ENTENDIDO';

    /** @param string[] $quitar preferencias anteriores que la persona pidió dejar de lado ("en otra zona") */
    public function __construct(
        public readonly string $tipo,
        public readonly Preferencias $preferencias = new Preferencias(),
        public readonly array $quitar = [],
    ) {
    }

    /** Intenciones que reciben el mensaje fijo y no consultan propiedades. */
    public function estaBloqueada(): bool
    {
        return in_array($this->tipo, [self::FUERA_DE_TEMA, self::DATOS_PRIVADOS], true);
    }
}
