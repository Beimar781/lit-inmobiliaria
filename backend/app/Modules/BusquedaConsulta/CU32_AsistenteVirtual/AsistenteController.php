<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

use App\Http\Controllers\Controller;
use App\Models\MensajeAsistente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * CU32: Asistente virtual de propiedades (Cliente público, sin iniciar sesión).
 *  1. El cliente escribe o dicta lo que busca                          -> mensaje()
 *  2. El sistema interpreta, busca entre las disponibles y responde    -> OrquestadorDelAsistente
 *  3. Al recargar la página se recupera la conversación                -> conversacion()
 *  4. "Nueva conversación" olvida lo anterior                          -> reiniciar()
 */
class AsistenteController extends Controller
{
    public function mensaje(AsistenteMensajeRequest $request, OrquestadorDelAsistente $orquestador): JsonResponse
    {
        return response()->json($orquestador->responder($request->session(), $request->validated('mensaje')));
    }

    public function conversacion(Request $request, ConversacionService $conversaciones, BuscadorRecomendador $buscador): JsonResponse
    {
        $conversacion = $conversaciones->actual($request->session());
        $mensajes = $conversacion
            ? $conversacion->mensajes()->orderByDesc('idmensaje')->limit(30)->get()->reverse()->values()
            : collect();

        return response()->json([
            'mensajes' => $mensajes->map(fn (MensajeAsistente $m) => [
                'emisor' => $m->emisor,
                'texto' => $m->texto,
                'origen' => $m->origen,
                'hora' => $m->fecha->format('H:i'),
                'propiedades' => $buscador->porIds($m->propiedades ?? []),
            ]),
            'preferencias' => (object) ($conversacion?->preferencias ?? []),
            'saludo' => Plantillas::SALUDO,
            'sugerencias' => Plantillas::INICIALES,
        ]);
    }

    public function reiniciar(Request $request, ConversacionService $conversaciones): JsonResponse
    {
        $conversaciones->olvidar($request->session());

        return response()->json([
            'respuesta' => Plantillas::REINICIO,
            'sugerencias' => Plantillas::INICIALES,
            'preferencias' => (object) [],
        ]);
    }
}
