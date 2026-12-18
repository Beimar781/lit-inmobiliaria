<?php

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Support\Facades\Broadcast;

/*
| Canales privados del panel de indicadores (CU33). El aviso solo dice "algo cambió"; las cifras se piden aparte.
|  - indicadores.admin        : Administrador.
|  - indicadores.agente.{id}  : ese Agente y el Administrador.
|  - indicadores.asistente    : Asistente Administrativo (solo avisos de pagos y contratos).
*/
Broadcast::channel('indicadores.admin', fn (Usuario $u) => $u->estaActivo() && $u->tieneRol(Rol::ADMINISTRADOR));

Broadcast::channel('indicadores.agente.{id}', fn (Usuario $u, int $id) => $u->estaActivo()
    && ($u->tieneRol(Rol::ADMINISTRADOR) || ($u->tieneRol(Rol::AGENTE) && (int) $u->idusuario === $id)));

Broadcast::channel('indicadores.asistente', fn (Usuario $u) => $u->estaActivo() && $u->tieneRol(Rol::ASISTENTE));
