<?php

namespace App\Modules\ReportesAdministracion\CU33_PanelIndicadores;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\Usuario;
use App\Services\BitacoraService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * CU33: Panel de indicadores (Administrador, Agente y Asistente).
 *  1. El actor abre el panel y ve los indicadores de los últimos 30 días según su rol  -> index()
 *  2. Cambia el periodo (y el Administrador, el agente)                                -> index() con parámetros
 *  3. "Actualizar" y el modo presentación piden las cifras sin recargar                -> datos()
 */
class PanelIndicadoresController extends Controller
{
    public function index(IndicadoresRequest $request, IndicadoresService $indicadores): View
    {
        $periodo = $request->periodo();
        $agente = $request->agente();

        BitacoraService::registrar('PANEL_INDICADORES_CONSULTADO', 'Reportes', 'Consultó el panel de indicadores', ['periodo' => $periodo->clave]);

        return view('reportesadministracion::CU33_PanelIndicadores.panel', [
            'datos' => $indicadores->paraRol($request->user(), $periodo, $agente),
            'periodo' => $periodo,
            'agente' => $agente,
            'agentes' => $request->user()->tieneRol(Rol::ADMINISTRADOR)
                ? Usuario::whereHas('rol', fn ($r) => $r->where('nombre', Rol::AGENTE))->orderBy('nombre')->pluck('nombre', 'idusuario')
                : null,
            'enlaces' => EnlacesDeIndicadores::para($request->user(), $periodo, $agente),
            'tiempoReal' => TiempoRealDeIndicadores::para($request->user()),
            'verContratos' => $request->user()->tieneRol(Rol::ADMINISTRADOR, Rol::AGENTE),
        ]);
    }

    public function datos(IndicadoresRequest $request, IndicadoresService $indicadores): JsonResponse
    {
        return response()->json($indicadores->paraRol($request->user(), $request->periodo(), $request->agente()));
    }
}
