<?php

namespace App\Modules\ReportesAdministracion\CU33_PanelIndicadores;

use App\Models\Rol;
use App\Models\Usuario;
use App\Services\EmisorDeIndicadores;

/**
 * Qué necesita el navegador para suscribirse a los avisos en vivo del panel (CU33).
 * Solo datos públicos: la clave de la aplicación Reverb es pública por diseño; el secreto jamás sale del servidor.
 */
class TiempoRealDeIndicadores
{
    /** @return array<string, mixed>|null null = sin tiempo real (el panel sigue funcionando con el botón "Actualizar"). */
    public static function para(Usuario $usuario): ?array
    {
        if (config('broadcasting.default') !== 'reverb' || ! EmisorDeIndicadores::hayDifusion()) {
            return null;
        }

        $canal = match (true) {
            $usuario->tieneRol(Rol::ADMINISTRADOR) => 'indicadores.admin',
            $usuario->tieneRol(Rol::AGENTE) => 'indicadores.agente.'.$usuario->idusuario,
            $usuario->tieneRol(Rol::ASISTENTE) => 'indicadores.asistente',
            default => null,
        };
        if (! $canal) {
            return null;
        }

        $c = config('broadcasting.connections.reverb');

        return [
            'clave' => $c['key'],
            'host' => $c['options']['host'],
            'puerto' => (int) $c['options']['port'],
            'tls' => ($c['options']['scheme'] ?? 'https') === 'https',
            'canal' => $canal,
            'autorizacion' => url('/broadcasting/auth'),
            'csrf' => csrf_token(),
        ];
    }
}
