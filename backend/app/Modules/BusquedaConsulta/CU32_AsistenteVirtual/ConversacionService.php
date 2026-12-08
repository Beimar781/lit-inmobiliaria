<?php

namespace App\Modules\BusquedaConsulta\CU32_AsistenteVirtual;

use App\Models\Conversacion;
use App\Models\MensajeAsistente;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Str;

/** CU32: la conversación del visitante, identificada por un token guardado en su sesión. No guarda datos personales. */
class ConversacionService
{
    private const CLAVE = 'asistente_token';

    /** La conversación de esta sesión, o null si todavía no escribió nada. */
    public function actual(Session $sesion): ?Conversacion
    {
        $token = $sesion->get(self::CLAVE);

        return is_string($token) ? Conversacion::where('token', $token)->first() : null;
    }

    public function obtenerOCrear(Session $sesion): Conversacion
    {
        if ($conversacion = $this->actual($sesion)) {
            return $conversacion;
        }

        $token = Str::random(64);
        $sesion->put(self::CLAVE, $token);

        return Conversacion::create(['token' => $token, 'fechainicio' => now(), 'fechaultima' => now()]);
    }

    public function olvidar(Session $sesion): void
    {
        $sesion->forget(self::CLAVE);
    }

    public function preferencias(Conversacion $conversacion): Preferencias
    {
        return Preferencias::desdeArreglo($conversacion->preferencias);
    }

    /** Guarda las preferencias; "zona" queda con la última zona mencionada (la usa el panel de indicadores). */
    public function guardar(Conversacion $conversacion, Preferencias $preferencias, ?string $zonaMencionada = null): void
    {
        $conversacion->preferencias = $preferencias->estaVacia() ? null : $preferencias->aArreglo();
        $conversacion->zona = $zonaMencionada !== null ? mb_substr($zonaMencionada, 0, 100) : $conversacion->zona;
        $conversacion->fechaultima = now();
        $conversacion->save();
    }

    /** @param int[]|null $propiedades */
    public function registrar(Conversacion $conversacion, string $emisor, string $texto, ?array $propiedades = null, ?string $origen = null): MensajeAsistente
    {
        return MensajeAsistente::create([
            'idconversacion' => $conversacion->idconversacion,
            'emisor' => $emisor,
            'texto' => mb_substr($emisor === MensajeAsistente::EMISOR_USUARIO ? Texto::sinDatosPersonales($texto) : strip_tags($texto), 0, 1000),
            'propiedades' => $propiedades ?: null,
            'origen' => $origen,
            'fecha' => now(),
        ]);
    }
}
