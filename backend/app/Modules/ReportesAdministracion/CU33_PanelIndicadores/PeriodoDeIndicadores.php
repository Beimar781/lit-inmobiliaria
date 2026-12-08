<?php

namespace App\Modules\ReportesAdministracion\CU33_PanelIndicadores;

use Carbon\CarbonImmutable;

/** CU33: el periodo elegido y el periodo anterior de igual duración (fechas en hora de Bolivia, ambos extremos incluidos). */
final class PeriodoDeIndicadores
{
    public const PREDETERMINADO = '30d';

    public const OPCIONES = ['30d' => '30 días', '90d' => '90 días', '6m' => '6 meses', '12m' => '12 meses'];

    private function __construct(
        public readonly string $clave,
        public readonly CarbonImmutable $desde,
        public readonly CarbonImmutable $hasta,
        public readonly CarbonImmutable $anteriorDesde,
        public readonly CarbonImmutable $anteriorHasta,
    ) {
    }

    /** Un valor inválido cae en el predeterminado. */
    public static function desde(mixed $clave): self
    {
        $clave = is_string($clave) && isset(self::OPCIONES[$clave]) ? $clave : self::PREDETERMINADO;
        $hoy = CarbonImmutable::now('America/La_Paz')->startOfDay();

        $desde = match ($clave) {
            '30d' => $hoy->subDays(29),
            '90d' => $hoy->subDays(89),
            '6m' => $hoy->subMonthsNoOverflow(6)->addDay(),
            '12m' => $hoy->subMonthsNoOverflow(12)->addDay(),
        };

        $anteriorHasta = $desde->subDay();
        $anteriorDesde = $anteriorHasta->subDays((int) round($desde->diffInDays($hoy)));

        return new self($clave, $desde, $hoy, $anteriorDesde, $anteriorHasta);
    }

    public function etiqueta(): string
    {
        return self::OPCIONES[$this->clave];
    }

    /** Meses que muestra el gráfico de ingresos. */
    public function meses(): int
    {
        return $this->clave === '12m' ? 12 : 6;
    }
}
