<?php

namespace App\Modules\ReportesAdministracion\CU33_PanelIndicadores;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Http\FormRequest;

/** CU33: periodo y agente del panel. Un valor inválido no es un error: se usa el predeterminado. */
class IndicadoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [];
    }

    public function periodo(): PeriodoDeIndicadores
    {
        return PeriodoDeIndicadores::desde($this->query('periodo'));
    }

    /** Solo el Administrador filtra por agente, y solo por un usuario que sea Agente. */
    public function agente(): ?int
    {
        $id = $this->query('agente');

        if (! $this->user()->tieneRol(Rol::ADMINISTRADOR) || ! is_string($id) || ! ctype_digit($id) || strlen($id) > 9) {
            return null;
        }

        return Usuario::whereKey((int) $id)->whereHas('rol', fn ($r) => $r->where('nombre', Rol::AGENTE))->exists() ? (int) $id : null;
    }
}
