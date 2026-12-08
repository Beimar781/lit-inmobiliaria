<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

/**
 * CU32: lo que el visitante ha dicho que busca. Objeto de valor: cada cambio devuelve una copia.
 * operacion = Venta / Alquiler / Anticrético; tipo = nombre de la categoría (Casa, Departamento...).
 */
final class Preferencias
{
    public function __construct(
        public readonly ?string $operacion = null,
        public readonly ?string $tipo = null,
        public readonly ?string $zona = null,
        public readonly ?float $preciomax = null,
        public readonly ?float $preciomin = null,
        public readonly ?int $habitaciones = null,
    ) {
    }

    /** Lo nuevo pisa lo anterior. Si cambia la operación, los precios anteriores ya no sirven (alquiler y venta no se comparan). */
    public function combinar(self $nueva): self
    {
        $cambiaOperacion = $nueva->operacion !== null && $this->operacion !== null && $nueva->operacion !== $this->operacion;
        $max = $nueva->preciomax ?? ($cambiaOperacion ? null : $this->preciomax);
        $min = $nueva->preciomin ?? ($cambiaOperacion ? null : $this->preciomin);

        // Un máximo nuevo menor que el mínimo anterior (o al revés) deja sin efecto el anterior.
        if ($max !== null && $min !== null && $min > $max) {
            $nueva->preciomax !== null ? $min = null : $max = null;
        }

        return new self(
            $nueva->operacion ?? $this->operacion,
            $nueva->tipo ?? $this->tipo,
            $nueva->zona ?? $this->zona,
            $max,
            $min,
            $nueva->habitaciones ?? $this->habitaciones,
        );
    }

    /** Copia sin los campos indicados. */
    public function sin(string ...$campos): self
    {
        $datos = $this->aArreglo();
        foreach ($campos as $campo) {
            unset($datos[$campo]);
        }

        return self::desdeArreglo($datos);
    }

    public function estaVacia(): bool
    {
        return $this->aArreglo() === [];
    }

    /** Solo los campos con valor. */
    public function aArreglo(): array
    {
        return array_filter([
            'operacion' => $this->operacion,
            'tipo' => $this->tipo,
            'zona' => $this->zona,
            'preciomax' => $this->preciomax,
            'preciomin' => $this->preciomin,
            'habitaciones' => $this->habitaciones,
        ], fn ($v) => $v !== null);
    }

    public static function desdeArreglo(?array $d): self
    {
        $d ??= [];

        return new self(
            $d['operacion'] ?? null,
            $d['tipo'] ?? null,
            $d['zona'] ?? null,
            isset($d['preciomax']) ? (float) $d['preciomax'] : null,
            isset($d['preciomin']) ? (float) $d['preciomin'] : null,
            isset($d['habitaciones']) ? (int) $d['habitaciones'] : null,
        );
    }
}
