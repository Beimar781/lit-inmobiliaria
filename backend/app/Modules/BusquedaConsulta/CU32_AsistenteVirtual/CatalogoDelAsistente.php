<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

use App\Models\Categoria;
use App\Models\Propiedad;
use App\Models\Ubicacion;

/** CU32: los valores REALES de la base contra los que se valida lo que se entiende (zonas, tipos y operaciones). */
class CatalogoDelAsistente
{
    private ?array $zonas = null;
    private ?array $tipos = null;

    /** Zonas y sectores de las propiedades que no están de baja. @return string[] */
    public function zonas(): array
    {
        return $this->zonas ??= Ubicacion::whereHas('propiedades', fn ($p) => $p->vigentes())->whereNotNull('zona')->pluck('zona')
            ->merge(Propiedad::vigentes()->whereNotNull('sector')->pluck('sector'))
            ->map(fn ($z) => trim((string) $z))->filter()->unique()->sort()->values()->all();
    }

    /** Nombres de las categorías. @return string[] */
    public function tipos(): array
    {
        return $this->tipos ??= Categoria::orderBy('nombre')->pluck('nombre')->all();
    }

    /** @return string[] */
    public function operaciones(): array
    {
        return Propiedad::TIPOS;
    }
}
