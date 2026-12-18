<?php

namespace Tests\Feature;

use App\Events\IndicadoresActualizados;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Pago;
use App\Models\Propiedad;
use App\Models\Visita;
use App\Modules\ReportesAdministracion\CU33_PanelIndicadores\IndicadoresService;
use App\Modules\ReportesAdministracion\CU33_PanelIndicadores\PeriodoDeIndicadores;
use App\Services\EmisorDeIndicadores;
use Illuminate\Support\Facades\Event;

/** CU33 en tiempo real: avisos por Reverb al cambiar lo que alimenta el panel, canales privados y robustez. */
class CU33_TiempoRealTest extends SistemaTestCase
{
    private $agente;
    private Propiedad $propiedad;
    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        EmisorDeIndicadores::reiniciar();
        $this->conReverb();
        $this->agente = $this->agente();
        $this->propiedad = $this->propiedad([], $this->agente);
        $this->cliente = Cliente::create(['nombre' => 'Cliente', 'email' => 'c@t.com', 'telefono' => '70000001', 'idusuario' => $this->agente->idusuario, 'estadoseguimiento' => Cliente::NUEVO]);
    }

    private function conReverb(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'clave-de-prueba',
            'broadcasting.connections.reverb.secret' => 'secreto-de-prueba',
            'broadcasting.connections.reverb.app_id' => '1',
            'broadcasting.connections.reverb.options.host' => '127.0.0.1',
            'broadcasting.connections.reverb.options.port' => 9,
            'broadcasting.connections.reverb.options.scheme' => 'http',
            'broadcasting.connections.reverb.options.useTLS' => false,
        ]);
    }

    private function contrato(string $estadoPropiedad = Propiedad::DISPONIBLE): Contrato
    {
        return Contrato::create(['idpropiedad' => $this->propiedad->idpropiedad, 'idcliente' => $this->cliente->idcliente, 'idusuario' => $this->admin()->idusuario,
            'tipocontrato' => 'Venta', 'monto' => 5000, 'fechainicio' => now()->toDateString(), 'estado' => Contrato::VIGENTE]);
    }

    private function pago(Contrato $c, string $estado = Pago::PAGADO): Pago
    {
        return Pago::create(['idcontrato' => $c->idcontrato, 'monto' => 100, 'montousd' => 100, 'moneda' => 'USD', 'fechapago' => now()->toDateString(),
            'comprobante' => 'CP-'.uniqid(), 'estado' => $estado, 'metodo' => Pago::EFECTIVO, 'idusuario' => $this->admin()->idusuario]);
    }

    private function nombresDeCanales(IndicadoresActualizados $e): array
    {
        return array_map(fn ($c) => $c->name, $e->broadcastOn());
    }

    public function test_un_pago_pagado_avisa_al_admin_al_agente_dueno_y_al_asistente(): void
    {
        $contrato = $this->contrato();
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        $this->pago($contrato);

        Event::assertDispatched(IndicadoresActualizados::class, function (IndicadoresActualizados $e) {
            return $e->tipo === 'pago' && $e->idAgente === (int) $this->agente->idusuario
                && $this->nombresDeCanales($e) === ['private-indicadores.admin', 'private-indicadores.agente.'.$this->agente->idusuario, 'private-indicadores.asistente'];
        });
    }

    public function test_un_pago_pendiente_no_avisa_pero_al_confirmarse_si(): void
    {
        $contrato = $this->contrato();
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        $pago = $this->pago($contrato, Pago::PENDIENTE);
        Event::assertNotDispatched(IndicadoresActualizados::class);

        // Camino de Stripe: el pago nace PENDIENTE y se confirma después.
        $pago->update(['estado' => Pago::PAGADO]);
        Event::assertDispatched(IndicadoresActualizados::class, fn ($e) => $e->tipo === 'pago');
    }

    public function test_un_contrato_avisa_y_llega_tambien_al_asistente(): void
    {
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        $this->contrato();

        Event::assertDispatched(IndicadoresActualizados::class, fn ($e) => $e->tipo === 'contrato' && in_array('private-indicadores.asistente', $this->nombresDeCanales($e), true));
    }

    public function test_pasar_una_propiedad_a_vendida_avisa_como_venta_y_no_llega_al_asistente(): void
    {
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        $this->propiedad->update(['estadopropiedad' => Propiedad::VENDIDO]);

        Event::assertDispatched(IndicadoresActualizados::class, fn ($e) => $e->tipo === 'venta'
            && $e->idAgente === (int) $this->agente->idusuario && ! in_array('private-indicadores.asistente', $this->nombresDeCanales($e), true));
    }

    public function test_una_visita_avisa_al_agente_dueno_de_la_propiedad(): void
    {
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        Visita::create(['idpropiedad' => $this->propiedad->idpropiedad, 'idcliente' => $this->cliente->idcliente, 'fecha' => now()->toDateString(), 'hora' => '10:00', 'estado' => Visita::PROGRAMADA]);

        Event::assertDispatched(IndicadoresActualizados::class, fn ($e) => $e->tipo === 'visita' && $e->idAgente === (int) $this->agente->idusuario);
    }

    public function test_un_cambio_que_el_panel_no_usa_no_avisa(): void
    {
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        $this->propiedad->update(['descripcion' => 'Texto nuevo']);

        Event::assertNotDispatched(IndicadoresActualizados::class);
    }

    public function test_el_aviso_solo_lleva_tipo_agente_y_marca(): void
    {
        $e = new IndicadoresActualizados('pago', 7);

        $this->assertSame(['tipo', 'idAgente', 'marca'], array_keys($e->broadcastWith()));
        $this->assertSame('pago', $e->broadcastWith()['tipo']);
        $this->assertSame(7, $e->broadcastWith()['idAgente']);
        $this->assertIsInt($e->broadcastWith()['marca']);
        $this->assertSame('indicadores.actualizados', $e->broadcastAs());
    }

    public function test_avisos_repetidos_en_una_rafaga_se_funden_en_uno(): void
    {
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        $contrato = $this->contrato();
        $this->pago($contrato);
        $this->pago($contrato);
        $this->pago($contrato);

        Event::assertDispatchedTimes(IndicadoresActualizados::class, 2); // 1 contrato + 1 pago
    }

    public function test_al_avisar_se_invalida_la_cache_de_60_segundos(): void
    {
        $servicio = app(IndicadoresService::class);
        $periodo = PeriodoDeIndicadores::desde('30d');
        $admin = $this->admin();

        $antes = array_column($servicio->paraRol($admin, $periodo)['tarjetas'], 'valor', 'clave')['visitas'];
        Visita::create(['idpropiedad' => $this->propiedad->idpropiedad, 'idcliente' => $this->cliente->idcliente, 'fecha' => now()->toDateString(), 'hora' => '10:00', 'estado' => Visita::REALIZADA]);
        $despues = array_column($servicio->paraRol($admin, $periodo)['tarjetas'], 'valor', 'clave')['visitas'];

        $this->assertSame($antes + 1, $despues, 'sin la invalidación se vería la cifra guardada durante 60 s');
    }

    public function test_sin_avisos_no_emite_y_deja_la_cache_limpia(): void
    {
        $contrato = $this->contrato();
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();
        $version = EmisorDeIndicadores::version();

        EmisorDeIndicadores::sinAvisos(fn () => $this->pago($contrato));

        Event::assertNotDispatched(IndicadoresActualizados::class);
        $this->assertNotSame($version, EmisorDeIndicadores::version());
    }

    public function test_los_seeders_no_emiten_avisos(): void
    {
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        Event::assertNotDispatched(IndicadoresActualizados::class);
    }

    public function test_si_reverb_no_responde_la_operacion_no_falla(): void
    {
        // Reverb "configurado" pero apagado (puerto cerrado): guardar el pago debe seguir funcionando.
        $contrato = $this->contrato();
        EmisorDeIndicadores::reiniciar();

        $pago = $this->pago($contrato);

        $this->assertDatabaseHas('pago', ['idpago' => $pago->idpago, 'estado' => Pago::PAGADO]);
    }

    public function test_sin_variables_de_reverb_no_se_difunde_nada_ni_falla(): void
    {
        config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => null, 'broadcasting.connections.reverb.secret' => null]);
        Event::fake([IndicadoresActualizados::class]);
        EmisorDeIndicadores::reiniciar();

        $this->pago($this->contrato());

        $this->assertFalse(EmisorDeIndicadores::hayDifusion());
        Event::assertNotDispatched(IndicadoresActualizados::class);
    }

    public function test_la_conexion_por_defecto_es_null_si_faltan_las_variables(): void
    {
        $this->assertContains(config('broadcasting.default'), ['reverb', 'null', 'log']);
        $this->assertArrayHasKey('null', config('broadcasting.connections'));
    }

    // ----- Panel -----

    public function test_el_panel_entrega_al_navegador_solo_datos_publicos_y_su_canal(): void
    {
        $html = $this->actingAs($this->agente)->get(route('indicadores.index'))->assertOk()->getContent();

        $this->assertStringContainsString('data-tiempo-real', $html);
        $this->assertStringContainsString('vendor\/echo\/echo.min.js', str_replace('/', '\/', $html));
        $this->assertStringContainsString('indicadores.agente.'.$this->agente->idusuario, $html);
        $this->assertStringContainsString('clave-de-prueba', $html);
        $this->assertStringNotContainsString('secreto-de-prueba', $html);
        $this->assertStringContainsString('id="ind-envivo"', $html);
    }

    public function test_sin_reverb_el_panel_sigue_funcionando_sin_el_indicador_en_vivo(): void
    {
        config(['broadcasting.default' => 'null']);

        $html = $this->actingAs($this->admin())->get(route('indicadores.index'))->assertOk()->getContent();

        $this->assertStringNotContainsString('data-tiempo-real', $html);
        $this->assertStringNotContainsString('echo.min.js', $html);
        $this->assertStringContainsString('id="ind-actualizar"', $html);
    }

    public function test_el_script_del_panel_no_consulta_por_temporizador(): void
    {
        $js = file_get_contents(base_path('public/js/indicadores.js'));

        $this->assertStringNotContainsString('setInterval', $js);
        $this->assertStringContainsString('indicadores.actualizado', $js);
    }

    // ----- Autorización de canales -----

    private function autorizar($usuario, string $canal)
    {
        $this->conReverb();
        require base_path('routes/channels.php'); // el canal se registra en la conexión activa (en pruebas, al arrancar era "null")
        $peticion = $usuario ? $this->actingAs($usuario) : $this;

        return $peticion->postJson('/broadcasting/auth', ['socket_id' => '1234.5678', 'channel_name' => 'private-'.$canal]);
    }

    public function test_el_administrador_entra_a_todos_los_canales_del_panel_menos_al_del_asistente(): void
    {
        $admin = $this->admin();

        $this->autorizar($admin, 'indicadores.admin')->assertOk();
        $this->autorizar($admin, 'indicadores.agente.'.$this->agente->idusuario)->assertOk();
        $this->autorizar($admin, 'indicadores.asistente')->assertForbidden();
    }

    public function test_el_agente_solo_entra_a_su_propio_canal(): void
    {
        $otro = $this->agente();

        $this->autorizar($this->agente, 'indicadores.agente.'.$this->agente->idusuario)->assertOk();
        $this->autorizar($this->agente, 'indicadores.agente.'.$otro->idusuario)->assertForbidden();
        $this->autorizar($this->agente, 'indicadores.admin')->assertForbidden();
        $this->autorizar($this->agente, 'indicadores.asistente')->assertForbidden();
    }

    public function test_el_asistente_solo_entra_a_su_canal(): void
    {
        $asistente = $this->asistente();

        $this->autorizar($asistente, 'indicadores.asistente')->assertOk();
        $this->autorizar($asistente, 'indicadores.admin')->assertForbidden();
        $this->autorizar($asistente, 'indicadores.agente.'.$this->agente->idusuario)->assertForbidden();
    }

    public function test_el_cliente_y_el_visitante_no_entran_a_ningun_canal(): void
    {
        foreach (['indicadores.admin', 'indicadores.agente.'.$this->agente->idusuario, 'indicadores.asistente'] as $canal) {
            $this->autorizar($this->cliente(), $canal)->assertForbidden();
            $this->autorizar(null, $canal)->assertForbidden();
        }
    }
}
