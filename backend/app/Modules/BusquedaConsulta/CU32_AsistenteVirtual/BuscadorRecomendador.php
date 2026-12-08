<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

use App\Models\Historial;
use App\Models\Propiedad;
use App\Modules\BusquedaConsulta\Compartido\BuscadorPropiedades;
use App\Modules\BusquedaConsulta\CU10_FiltrarPropiedades\FiltrosPropiedades;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * CU32: busca y ordena propiedades para recomendar. SOLO las disponibles (mismo alcance que el catálogo público).
 * La búsqueda la hace siempre el sistema, nunca la IA.
 */
class BuscadorRecomendador
{
    private const CANDIDATAS = 200;

    /**
     * Coincidencias exactas o, si no hay, alternativas relajando: presupuesto, luego zona y luego tipo.
     *
     * @return array{propiedades: array, alternativas: bool}
     */
    public function buscar(Preferencias $p, bool $masBaratas = false): array
    {
        $intentos = [$p];
        $relajada = $p;
        if ($relajada->preciomax !== null) {
            $relajada = new Preferencias($relajada->operacion, $relajada->tipo, $relajada->zona,
                round($relajada->preciomax * (1 + (float) config('asistente.margen_presupuesto')), 2), $relajada->preciomin, $relajada->habitaciones);
            $intentos[] = $relajada;
        }
        if ($relajada->zona !== null) {
            $intentos[] = $relajada = $relajada->sin('zona');
        }
        if ($relajada->tipo !== null) {
            $intentos[] = $relajada = $relajada->sin('tipo');
        }

        foreach ($intentos as $numero => $intento) {
            $consulta = $this->consulta($intento);
            $encontradas = ($masBaratas ? $consulta->orderBy('precio') : $consulta->orderByDesc('idpropiedad'))
                ->limit(self::CANDIDATAS)->get();

            if ($encontradas->isEmpty()) {
                continue;
            }

            if (! $masBaratas) {
                $encontradas = $encontradas->sortByDesc(fn (Propiedad $x) => [$this->puntaje($x, $p), $x->idpropiedad]);
            }

            return ['propiedades' => $this->tarjetas($encontradas->take($this->maximo())), 'alternativas' => $numero > 0];
        }

        return ['propiedades' => [], 'alternativas' => false];
    }

    /**
     * Las registradas en los últimos días configurados; si no hay ninguna, las más recientes.
     *
     * @return array{propiedades: array, sinNovedades: bool}
     */
    public function novedades(Preferencias $p): array
    {
        $recientes = fn (Builder $c) => $c->orderByDesc('fecharegistro')->orderByDesc('idpropiedad')->limit($this->maximo())->get();
        $desde = now()->subDays((int) config('asistente.dias_novedades'));

        $nuevas = $recientes($this->consulta($p)->where('fecharegistro', '>=', $desde));
        if ($nuevas->isNotEmpty()) {
            return ['propiedades' => $this->tarjetas($nuevas), 'sinNovedades' => false];
        }

        $otras = $recientes($this->consulta($p));
        if ($otras->isEmpty()) {
            $otras = $recientes($this->consulta(new Preferencias()));
        }

        return ['propiedades' => $this->tarjetas($otras), 'sinNovedades' => true];
    }

    /** Disponibles cuyo último cambio de precio (según el historial) fue a la baja. @return array{propiedades: array} */
    public function rebajas(Preferencias $p): array
    {
        $cambios = Historial::where('tipo', Historial::MODIFICACION)
            ->whereLike('valoractual', '%"precio"%')
            ->whereIn('idpropiedad', $this->consulta($p)->select('idpropiedad'))
            ->orderByDesc('fecha')->orderByDesc('idhistorial')
            ->get(['idpropiedad', 'valoranterior', 'valoractual']);

        $anteriores = [];
        $vistas = [];
        foreach ($cambios as $cambio) {
            if (isset($vistas[$cambio->idpropiedad])) {
                continue;
            }
            $vistas[$cambio->idpropiedad] = true;

            $antes = json_decode((string) $cambio->valoranterior, true)['precio'] ?? null;
            $despues = json_decode((string) $cambio->valoractual, true)['precio'] ?? null;
            if (is_numeric($antes) && is_numeric($despues) && (float) $despues < (float) $antes) {
                $anteriores[$cambio->idpropiedad] = (float) $antes;
            }
        }

        $tarjetas = array_values(array_filter(
            $this->porIds(array_slice(array_keys($anteriores), 0, $this->maximo())),
            fn (array $t) => $t['precio'] < $anteriores[$t['id']],
        ));

        return ['propiedades' => array_map(fn (array $t) => $t + ['precio_anterior' => $anteriores[$t['id']]], $tarjetas)];
    }

    /** Tarjetas de los ids indicados, en ese orden y solo si siguen disponibles. */
    public function porIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $encontradas = $this->consulta(new Preferencias())->whereIn('idpropiedad', $ids)->get()->keyBy('idpropiedad');

        return $this->tarjetas(collect($ids)->map(fn ($id) => $encontradas->get($id))->filter());
    }

    private function maximo(): int
    {
        return (int) config('asistente.max_resultados');
    }

    private function consulta(Preferencias $p): Builder
    {
        $consulta = Propiedad::disponibles()->with(['categoria', 'ubicacion', 'imagenes']);

        BuscadorPropiedades::filtros($consulta, new FiltrosPropiedades(
            tipo: $p->operacion,
            precioMin: $p->preciomin,
            precioMax: $p->preciomax,
            habitaciones: $p->habitaciones,
        ));

        return $consulta
            ->when($p->tipo, fn (Builder $c, $tipo) => $c->whereHas('categoria', fn (Builder $x) => $x->where('nombre', $tipo)))
            // La zona puede estar en el sector de la propiedad o en la zona de su ubicación.
            ->when($p->zona, fn (Builder $c, $zona) => $c->where(fn (Builder $d) => $d
                ->whereLike('sector', "%{$zona}%")
                ->orWhereHas('ubicacion', fn (Builder $u) => $u->whereLike('zona', "%{$zona}%"))));
    }

    /** Zona, cercanía al presupuesto, tipo, dormitorios y recencia. */
    private function puntaje(Propiedad $x, Preferencias $p): float
    {
        $puntos = 0.0;

        if ($p->zona !== null) {
            $lugares = Texto::normalizar($x->sector . ' ' . $x->ubicacion?->zona);
            $puntos += str_contains($lugares, Texto::normalizar($p->zona)) ? 40 : 0;
        }
        if ($p->preciomax !== null) {
            $puntos += max(0, 25 * (1 - abs($p->preciomax - (float) $x->precio) / $p->preciomax));
        }
        if ($p->tipo !== null && $x->categoria?->nombre === $p->tipo) {
            $puntos += 20;
        }
        if ($p->habitaciones !== null && (int) $x->habitaciones >= $p->habitaciones) {
            $puntos += (int) $x->habitaciones === $p->habitaciones ? 15 : 10;
        }
        if ($x->fecharegistro !== null) {
            $puntos += max(0, 5 - abs($x->fecharegistro->diffInDays(now())) / 30);
        }

        return round($puntos, 3);
    }

    /** Solo datos públicos del catálogo. */
    private function tarjetas(Collection $propiedades): array
    {
        return $propiedades->map(fn (Propiedad $x) => [
            'id' => (int) $x->idpropiedad,
            'titulo' => $x->titulo,
            'precio' => (float) $x->precio,
            'moneda' => 'USD',
            'etiqueta_precio' => 'USD ' . number_format((float) $x->precio, 0, '.', ',') . ($x->tipopropiedad === 'Alquiler' ? ' / mes' : ''),
            'sector' => $x->sector ?: $x->ubicacion?->zona,
            'zona' => $x->ubicacion?->zona,
            'tipo' => $x->categoria?->nombre,
            'operacion' => $x->tipopropiedad,
            'dormitorios' => $x->habitaciones === null ? null : (int) $x->habitaciones,
            'banos' => $x->banos === null ? null : (int) $x->banos,
            'superficie' => $x->superficie === null ? null : (float) $x->superficie,
            'foto' => $x->imagenPrincipal ? asset($x->imagenPrincipal->ruta) : null,
            'url_ficha' => route('catalogo.detalle', $x->idpropiedad),
            'url_visita' => route('visitas.create', $x->idpropiedad),
        ])->values()->all();
    }
}
