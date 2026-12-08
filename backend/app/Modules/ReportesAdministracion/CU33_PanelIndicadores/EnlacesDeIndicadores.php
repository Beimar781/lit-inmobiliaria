<?php

namespace App\Modules\ReportesAdministracion\CU33_PanelIndicadores;

use App\Models\Cliente;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Visita;

/**
 * CU33: a qué reporte detallado del CU20 lleva cada tarjeta y gráfico, con los criterios del periodo.
 * Solo se ofrece un enlace si el rol puede pedir ese reporte y sus cifras son comparables con las del panel.
 */
final class EnlacesDeIndicadores
{
    /** @return array<string, string> clave de tarjeta o código de gráfico => URL */
    public static function para(Usuario $usuario, PeriodoDeIndicadores $periodo, ?int $agente): array
    {
        $reporte = fn (array $criterios) => route('reportes.generar', array_filter($criterios, fn ($v) => $v !== null));
        $fechas = ['desde' => $periodo->desde->toDateString(), 'hasta' => $periodo->hasta->toDateString()];
        $admin = $usuario->tieneRol(Rol::ADMINISTRADOR);
        $enlaces = [];

        // Pagos y contratos: el CU20 filtra el agente por quien registró, así que con filtro por agente no se enlazan.
        if (! $usuario->tieneRol(Rol::AGENTE) && $agente === null) {
            $enlaces['ingresos'] = $reporte(['tipo' => 'pagos', 'estado' => 'PAGADO'] + $fechas);
            $enlaces['contratos'] = $reporte(['tipo' => 'contratos'] + $fechas);
            $enlaces['G2'] = $reporte(['tipo' => 'pagos', 'agrupacion' => 'mes']);
        }
        if ($usuario->tieneRol(Rol::AGENTE)) {
            $enlaces['contratos'] = route('contratos.index'); // el Agente no tiene reporte de contratos: va a sus contratos (CU27)
        }

        if ($admin || $usuario->tieneRol(Rol::AGENTE)) {
            $enlaces['prospectos'] = $reporte(['tipo' => 'clientes', 'idagente' => $agente] + $fechas);
            $enlaces['visitas'] = $reporte(['tipo' => 'visitas', 'estado' => Visita::REALIZADA, 'idagente' => $agente] + $fechas);
            $enlaces['disponibles'] = $reporte(['tipo' => 'propiedades', 'estado' => 'DISPONIBLE', 'idagente' => $agente]);
            $enlaces['G1'] = $reporte(['tipo' => 'propiedades', 'agrupacion' => 'estado', 'idagente' => $agente]);
            $enlaces['G3'] = $reporte(['tipo' => 'clientes', 'agrupacion' => 'estado', 'idagente' => $agente]);
            $enlaces['G4'] = $reporte(['tipo' => 'visitas', 'agrupacion' => $admin ? 'agente' : 'estado', 'idagente' => $agente] + $fechas);
        }

        return $enlaces;
    }
}
