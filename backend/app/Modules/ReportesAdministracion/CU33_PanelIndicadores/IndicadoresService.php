<?php

namespace App\Modules\ReportesAdministracion\CU33_PanelIndicadores;

use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Conversacion;
use App\Models\Interes;
use App\Models\MensajeAsistente;
use App\Models\Pago;
use App\Models\Propiedad;
use App\Models\Resena;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Visita;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use App\Services\EmisorDeIndicadores;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * CU33: calcula los indicadores del panel con agregaciones en la base (sin cargar tablas enteras).
 * El alcance se decide aquí, en el servidor: lo que un rol no puede ver no se calcula ni se envía.
 * Ingresos y contratos usan las mismas reglas que los reportes del CU20 (solo pagos PAGADO, en dólares).
 */
class IndicadoresService
{
    private const SEGUNDOS_CACHE = 60;

    /** Qué ve cada rol. */
    private const ALCANCE = [
        Rol::ADMINISTRADOR => [
            'tarjetas' => ['ingresos', 'contratos', 'prospectos', 'visitas', 'disponibles', 'calificacion'],
            'graficos' => ['G1', 'G2', 'G3', 'G4', 'G5', 'G6'],
            'listas' => ['contratos_por_vencer', 'ultimas_propiedades'],
        ],
        Rol::AGENTE => [
            'tarjetas' => ['contratos', 'prospectos', 'visitas', 'disponibles', 'calificacion'],
            'graficos' => ['G1', 'G3', 'G4', 'G5'],
            'listas' => ['contratos_por_vencer', 'ultimas_propiedades'],
        ],
        Rol::ASISTENTE => [
            'tarjetas' => ['ingresos', 'contratos'],
            'graficos' => ['G2'],
            'listas' => ['contratos_por_vencer'],
        ],
    ];

    /** @return array{tarjetas: string[], graficos: string[], listas: string[]} */
    public static function alcance(Usuario $usuario): array
    {
        foreach (self::ALCANCE as $rol => $alcance) {
            if ($usuario->tieneRol($rol)) {
                return $alcance;
            }
        }

        abort(403);
    }

    /** Todo lo que el panel muestra a este usuario. Se guarda 60 segundos por usuario, periodo y agente. */
    public function paraRol(Usuario $usuario, PeriodoDeIndicadores $periodo, ?int $agente = null): array
    {
        $alcance = self::alcance($usuario);

        // El Agente siempre queda limitado a lo suyo; solo el Administrador puede elegir un agente.
        $agente = match (true) {
            $usuario->tieneRol(Rol::AGENTE) => (int) $usuario->idusuario,
            $usuario->tieneRol(Rol::ADMINISTRADOR) => $agente,
            default => null,
        };

        $clave = implode(':', ['indicadores', EmisorDeIndicadores::version(), $usuario->idusuario, $periodo->clave, $agente ?? 0, $periodo->hasta->toDateString()]);

        return Cache::remember($clave, self::SEGUNDOS_CACHE, function () use ($alcance, $periodo, $agente) {
            $graficos = [];
            foreach ($alcance['graficos'] as $codigo) {
                $graficos[$codigo] = match ($codigo) {
                    'G1' => $this->propiedadesPorEstado($agente),
                    'G2' => $this->ingresosPorMes($periodo, $agente),
                    'G3' => $this->embudoDeProspectos($agente),
                    'G4' => $this->visitasPorAgente($periodo, $agente),
                    'G5' => $this->zonasConInteres($periodo, $agente, in_array('G6', $alcance['graficos'], true)),
                    'G6' => $this->consultasPorDia($periodo),
                };
            }

            $listas = [];
            foreach ($alcance['listas'] as $nombre) {
                $listas[$nombre] = $nombre === 'contratos_por_vencer' ? $this->contratosPorVencer($agente) : $this->ultimasPropiedades($agente);
            }

            return [
                'periodo' => [
                    'clave' => $periodo->clave,
                    'desde' => $periodo->desde->toDateString(),
                    'hasta' => $periodo->hasta->toDateString(),
                ],
                'tarjetas' => array_map(fn (string $t) => $this->tarjeta($t, $periodo, $agente), $alcance['tarjetas']),
                'graficos' => $graficos,
                'listas' => $listas,
                'actualizado' => CarbonImmutable::now('America/La_Paz')->format('H:i'),
            ];
        });
    }

    // ------------------------------------------------------------------ tarjetas

    private function tarjeta(string $clave, PeriodoDeIndicadores $p, ?int $agente): array
    {
        $comparada = fn (string $titulo, string $formato, \Closure $calculo) => $this->conVariacion(
            $clave, $titulo, $formato, $calculo($p->desde, $p->hasta), $calculo($p->anteriorDesde, $p->anteriorHasta),
        );
        $actual = fn (string $titulo, string $formato, int|float $valor) => [
            'clave' => $clave, 'titulo' => $titulo, 'valor' => $valor, 'anterior' => 0, 'variacion' => 0, 'formato' => $formato, 'compara' => false,
        ];

        return match ($clave) {
            'ingresos' => $comparada('Ingresos del periodo', 'usd', fn ($d, $h) => $this->ingresos($d, $h, $agente)),
            'contratos' => $comparada('Contratos nuevos', 'entero', fn ($d, $h) => $this->contratosNuevos($d, $h, $agente)),
            'prospectos' => $comparada('Prospectos nuevos', 'entero', fn ($d, $h) => $this->prospectosNuevos($d, $h, $agente)),
            'visitas' => $comparada('Visitas realizadas', 'entero', fn ($d, $h) => $this->visitasRealizadas($d, $h, $agente)),
            'disponibles' => $actual('Propiedades disponibles', 'entero', $this->disponibles($agente)),
            'calificacion' => $actual('Calificación promedio', 'decimal', $this->calificacion($agente)),
        };
    }

    private function conVariacion(string $clave, string $titulo, string $formato, int|float $valor, int|float $anterior): array
    {
        // Sin periodo anterior no se divide por cero: 100 % si ahora hay algo, 0 % si sigue sin haber.
        $variacion = $anterior == 0 ? ($valor == 0 ? 0 : 100) : round(($valor - $anterior) / $anterior * 100, 1);

        return compact('clave', 'titulo', 'valor', 'anterior', 'variacion', 'formato') + ['compara' => true];
    }

    private function ingresos(CarbonImmutable $desde, CarbonImmutable $hasta, ?int $agente): float
    {
        return round((float) $this->pagos($desde, $hasta, $agente)->sum('montousd'), 2);
    }

    private function contratosNuevos(CarbonImmutable $desde, CarbonImmutable $hasta, ?int $agente): int
    {
        return $this->entre($this->contratos($agente), 'fechainicio', $desde, $hasta)->count();
    }

    private function prospectosNuevos(CarbonImmutable $desde, CarbonImmutable $hasta, ?int $agente): int
    {
        return $this->entre($this->prospectos($agente), 'fecharegistro', $desde, $hasta)->count();
    }

    private function visitasRealizadas(CarbonImmutable $desde, CarbonImmutable $hasta, ?int $agente): int
    {
        return $this->entre($this->visitas($agente), 'fecha', $desde, $hasta)->where('estado', Visita::REALIZADA)->count();
    }

    private function disponibles(?int $agente): int
    {
        return $this->propiedades($agente)->disponibles()->count();
    }

    private function calificacion(?int $agente): float
    {
        $promedio = Resena::query()
            ->when($agente, fn (Builder $q) => $q->whereHas('propiedad', fn (Builder $p) => $p->where('idusuario', $agente)))
            ->avg('puntuacion');

        return round((float) $promedio, 1);
    }

    // ------------------------------------------------------------------ gráficos

    /** G1 */
    private function propiedadesPorEstado(?int $agente): array
    {
        $conteo = $this->propiedades($agente)->vigentes()->selectRaw('estadopropiedad, count(*) as total')
            ->groupBy('estadopropiedad')->pluck('total', 'estadopropiedad');
        $estados = [Propiedad::DISPONIBLE, Propiedad::RESERVADO, Propiedad::VENDIDO, Propiedad::ALQUILADO];

        return $this->grafico(
            array_map(fn ($e) => ucfirst(strtolower($e)), $estados),
            ['Propiedades' => array_map(fn ($e) => (int) ($conteo[$e] ?? 0), $estados)],
        );
    }

    /** G2 */
    private function ingresosPorMes(PeriodoDeIndicadores $p, ?int $agente): array
    {
        $primero = $p->hasta->startOfMonth()->subMonthsNoOverflow($p->meses() - 1);
        $meses = [];
        for ($i = 0; $i < $p->meses(); $i++) {
            $meses[$primero->addMonthsNoOverflow($i)->format('Y-m')] = 0.0;
        }

        $porDia = $this->pagos($primero, $p->hasta, $agente)
            ->selectRaw('DATE(fechapago) as dia, sum(montousd) as total')->groupBy(DB::raw('DATE(fechapago)'))->toBase()->get();
        foreach ($porDia as $fila) {
            $mes = substr((string) $fila->dia, 0, 7);
            if (isset($meses[$mes])) {
                $meses[$mes] += (float) $fila->total;
            }
        }

        return $this->grafico(
            array_map(fn (string $m) => substr($m, 5, 2) . '/' . substr($m, 0, 4), array_keys($meses)),
            ['Ingresos (USD)' => array_map(fn ($v) => round($v, 2), array_values($meses))],
        );
    }

    /** G3: la situación actual de todos los prospectos, por etapa. */
    private function embudoDeProspectos(?int $agente): array
    {
        $conteo = $this->prospectos($agente)->selectRaw('estadoseguimiento, count(*) as total')
            ->groupBy('estadoseguimiento')->pluck('total', 'estadoseguimiento');

        return $this->grafico(
            array_values(Cliente::ESTADOS),
            ['Prospectos' => array_map(fn ($e) => (int) ($conteo[$e] ?? 0), array_keys(Cliente::ESTADOS))],
        );
    }

    /** G4 */
    private function visitasPorAgente(PeriodoDeIndicadores $p, ?int $agente): array
    {
        $filas = $this->entre($this->visitas($agente), 'visita.fecha', $p->desde, $p->hasta)
            ->join('propiedad', 'propiedad.idpropiedad', '=', 'visita.idpropiedad')
            ->leftJoin('usuario', 'usuario.idusuario', '=', 'propiedad.idusuario')
            ->selectRaw('propiedad.idusuario as agente, usuario.nombre as nombre, visita.estado as estado, count(*) as total')
            ->groupBy('propiedad.idusuario', 'usuario.nombre', 'visita.estado')
            ->orderBy('usuario.nombre')
            ->toBase()->get();

        $agentes = [];
        $conteo = [];
        foreach ($filas as $fila) {
            $id = (int) $fila->agente;
            $agentes[$id] = $fila->nombre ?? 'Sin agente';
            $conteo[$fila->estado][$id] = (int) $fila->total;
        }

        $series = [];
        foreach (Visita::ESTADOS as $estado => $nombre) {
            $series[$nombre] = array_map(fn (int $id) => $conteo[$estado][$id] ?? 0, array_keys($agentes));
        }

        return $this->grafico(array_values($agentes), $series);
    }

    /** G5: "Me interesa" por zona y, para el Administrador, las consultas al asistente por zona. */
    private function zonasConInteres(PeriodoDeIndicadores $p, ?int $agente, bool $conAsistente): array
    {
        $zonas = [];
        $interes = $this->entre(Interes::query(), 'interes.fecha', $p->desde, $p->hasta)
            ->join('propiedad', 'propiedad.idpropiedad', '=', 'interes.idpropiedad')
            ->leftJoin('ubicacion', 'ubicacion.idubicacion', '=', 'propiedad.idubicacion')
            ->when($agente, fn (Builder $q) => $q->where('propiedad.idusuario', $agente))
            ->selectRaw("COALESCE(NULLIF(propiedad.sector, ''), ubicacion.zona, 'Sin zona') as lugar, count(*) as total")
            ->groupBy(DB::raw("COALESCE(NULLIF(propiedad.sector, ''), ubicacion.zona, 'Sin zona')"))
            ->toBase()->get();
        foreach ($interes as $fila) {
            $zonas[$fila->lugar]['interes'] = (int) $fila->total;
        }

        // Las consultas al asistente no pertenecen a ningún agente: no se muestran al filtrar por agente.
        $conAsistente = $conAsistente && $agente === null;
        if ($conAsistente) {
            $consultas = $this->entre(Conversacion::query(), 'fechaultima', $p->desde, $p->hasta)->whereNotNull('zona')
                ->selectRaw('zona, count(*) as total')->groupBy('zona')->toBase()->get();
            foreach ($consultas as $fila) {
                $zonas[$fila->zona]['asistente'] = (int) $fila->total;
            }
        }

        ksort($zonas);
        uasort($zonas, fn ($a, $b) => array_sum($b) <=> array_sum($a));
        $zonas = array_slice($zonas, 0, 8, true);

        $series = ['Me interesa' => array_values(array_map(fn ($z) => $z['interes'] ?? 0, $zonas))];
        if ($conAsistente) {
            $series['Consultas al asistente'] = array_values(array_map(fn ($z) => $z['asistente'] ?? 0, $zonas));
        }

        return $this->grafico(array_map('strval', array_keys($zonas)), $series);
    }

    /** G6: mensajes de visitantes al asistente por día del periodo. */
    private function consultasPorDia(PeriodoDeIndicadores $p): array
    {
        $porDia = $this->entre(MensajeAsistente::query(), 'fecha', $p->desde, $p->hasta)
            ->where('emisor', MensajeAsistente::EMISOR_USUARIO)
            ->selectRaw('DATE(fecha) as dia, count(*) as total')->groupBy(DB::raw('DATE(fecha)'))->toBase()->pluck('total', 'dia');

        $etiquetas = [];
        $datos = [];
        for ($dia = $p->desde; $dia->lte($p->hasta); $dia = $dia->addDay()) {
            $etiquetas[] = $dia->format('d/m');
            $datos[] = (int) ($porDia[$dia->toDateString()] ?? 0);
        }

        return $this->grafico($etiquetas, ['Consultas' => $datos]);
    }

    /** @param array<string, array> $series */
    private function grafico(array $etiquetas, array $series): array
    {
        return [
            'etiquetas' => $etiquetas,
            'series' => array_map(fn ($nombre, $datos) => ['nombre' => $nombre, 'datos' => $datos], array_keys($series), array_values($series)),
        ];
    }

    // ------------------------------------------------------------------ listas

    private function contratosPorVencer(?int $agente): array
    {
        $hoy = CarbonImmutable::now('America/La_Paz')->startOfDay();

        return $this->entre($this->contratos($agente)->vigentes(), 'fechafin', $hoy, $hoy->addDays(30))
            ->with(['propiedad', 'cliente'])->orderBy('fechafin')->orderBy('idcontrato')->limit(5)->get()
            ->map(fn (Contrato $c) => [
                'id' => (int) $c->idcontrato,
                'propiedad' => trim(($c->propiedad?->codigo ?? '') . ' ' . ($c->propiedad?->titulo ?? '')),
                'cliente' => $c->cliente?->nombre,
                'tipo' => $c->tipocontrato,
                'fechafin' => $c->fechafin->format('d/m/Y'),
                'dias' => (int) round($hoy->diffInDays(CarbonImmutable::parse($c->fechafin->toDateString(), 'America/La_Paz'))),
            ])->all();
    }

    private function ultimasPropiedades(?int $agente): array
    {
        return $this->propiedades($agente)->vigentes()->orderByDesc('fecharegistro')->orderByDesc('idpropiedad')->limit(5)->get()
            ->map(fn (Propiedad $p) => [
                'id' => (int) $p->idpropiedad,
                'codigo' => $p->codigo,
                'titulo' => $p->titulo,
                'precio' => (float) $p->precio,
                'estado' => ucfirst(strtolower($p->estadopropiedad)),
                'fecha' => $p->fecharegistro?->format('d/m/Y'),
            ])->all();
    }

    // ------------------------------------------------------------------ alcance de cada tabla

    private function propiedades(?int $agente): Builder
    {
        return Propiedad::query()->when($agente, fn (Builder $q) => $q->where('idusuario', $agente));
    }

    private function prospectos(?int $agente): Builder
    {
        return Cliente::query()->when($agente, fn (Builder $q) => $q->where('idusuario', $agente));
    }

    private function visitas(?int $agente): Builder
    {
        return Visita::query()->when($agente, fn (Builder $q) => $q->whereHas('propiedad', fn (Builder $p) => $p->where('idusuario', $agente)));
    }

    /** El mismo criterio del CU27: los contratos de las propiedades del agente. */
    private function contratos(?int $agente): Builder
    {
        return Contrato::query()->when($agente, fn (Builder $q) => $q->whereHas('propiedad', fn (Builder $p) => $p->where('idusuario', $agente)));
    }

    private function pagos(CarbonImmutable $desde, CarbonImmutable $hasta, ?int $agente): Builder
    {
        return $this->entre(Pago::query(), 'fechapago', $desde, $hasta)->where('estado', Pago::PAGADO)
            ->when($agente, fn (Builder $q) => $q->whereHas('contrato.propiedad', fn (Builder $p) => $p->where('idusuario', $agente)));
    }

    private function entre(Builder $consulta, string $columna, CarbonImmutable $desde, CarbonImmutable $hasta): Builder
    {
        return $consulta->whereDate($columna, '>=', $desde->toDateString())->whereDate($columna, '<=', $hasta->toDateString());
    }
}
