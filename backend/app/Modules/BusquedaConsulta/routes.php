<?php

use App\Modules\BusquedaConsulta\CU11_VerDetallePropiedad\VerDetallePropiedadController;
use App\Modules\BusquedaConsulta\CU9_BuscarPropiedades\BuscarPropiedadesController;
use App\Modules\BusquedaConsulta\CU32_AsistenteVirtual\AsistenteController;
use Illuminate\Support\Facades\Route;

// Paquete P3 - Búsqueda y Consulta de Inmuebles
// El catálogo es PÚBLICO: estas rutas no piden iniciar sesión.

// CU9: Buscar propiedades (con los filtros del CU10 sobre la misma pantalla)
Route::get('/catalogo', [BuscarPropiedadesController::class, 'index'])->name('catalogo.index');

// CU11: Ver detalle de propiedad (el "Me interesa" de la ficha es el CU12, paquete CRM)
Route::get('/catalogo/{propiedad}', [VerDetallePropiedadController::class, 'mostrar'])
    ->whereNumber('propiedad')
    ->name('catalogo.detalle');

// CU32: Asistente virtual de propiedades (público, responde en JSON)
Route::post('/asistente/mensaje', [AsistenteController::class, 'mensaje'])->middleware('throttle:asistente')->name('asistente.mensaje');
Route::get('/asistente/conversacion', [AsistenteController::class, 'conversacion'])->name('asistente.conversacion');
Route::post('/asistente/reiniciar', [AsistenteController::class, 'reiniciar'])->middleware('throttle:30,1')->name('asistente.reiniciar');
