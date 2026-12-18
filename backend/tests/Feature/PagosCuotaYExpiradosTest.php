<?php

namespace Tests\Feature;

use App\Events\IndicadoresActualizados;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Pago;
use App\Models\Usuario;
use App\Modules\AgendaVisitasPagos\Compartido\CuotaSugerida;
use App\Modules\ReportesAdministracion\CU33_PanelIndicadores\IndicadoresService;
use App\Modules\ReportesAdministracion\CU33_PanelIndicadores\PeriodoDeIndicadores;
use App\Services\EmisorDeIndicadores;
use App\Services\StripeService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Event;
use Tests\Support\StripeFalso;

/**
 * Pagos del cliente: cuota mensual prellenada y pagos con tarjeta abandonados (EXPIRADO). Stripe se simula (nunca se llama).
 */
class PagosCuotaYExpiradosTest extends SistemaTestCase
{
    private const SECRETO = 'whsec_secreto_de_prueba';

    private StripeFalso $stripe;
    private Usuario $cuenta;
    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-15 10:00:00', 'America/La_Paz'));
        $this->stripe = new StripeFalso();
        $this->app->instance(StripeService::class, $this->stripe);
        config(['services.stripe.webhook_secret' => self::SECRETO, 'services.stripe.secret' => 'sk_test_no_se_usa']);

        $this->cuenta = $this->cliente(['nombre' => 'Clara Cliente', 'email' => 'clara@correo.com']);
        $this->cliente = Cliente::create(['nombre' => 'Clara Cliente', 'email' => 'clara@correo.com', 'idusuariocuenta' => $this->cuenta->idusuario]);
    }

    /** Alquiler de USD 5500 en 10 cuotas de 550 (01/12/2026 al 01/10/2027). */
    private function alquiler(float $monto = 5500): Contrato
    {
        return Contrato::create([
            'idpropiedad' => $this->propiedad(['titulo' => 'Depto Equipetrol'])->idpropiedad, 'idcliente' => $this->cliente->idcliente,
            'tipocontrato' => 'Alquiler', 'monto' => $monto, 'fechainicio' => '2026-12-01', 'fechafin' => '2027-10-01', 'estado' => Contrato::VIGENTE,
        ]);
    }

    private function venta(float $monto = 8000): Contrato
    {
        return Contrato::create([
            'idpropiedad' => $this->propiedad()->idpropiedad, 'idcliente' => $this->cliente->idcliente,
            'tipocontrato' => 'Venta', 'monto' => $monto, 'fechainicio' => '2026-12-01', 'estado' => Contrato::VIGENTE,
        ]);
    }

    private function pagado(Contrato $contrato, float $monto): Pago
    {
        return Pago::create(['idcontrato' => $contrato->idcontrato, 'monto' => $monto, 'montousd' => $monto, 'moneda' => 'USD', 'fechapago' => now(),
            'estado' => Pago::PAGADO, 'metodo' => Pago::EFECTIVO, 'comprobante' => 'CP-'.uniqid()]);
    }

    /** El cliente inicia un pago con tarjeta desde su portal y queda PENDIENTE. */
    private function iniciarPago(Contrato $contrato, string $monto): Pago
    {
        $this->actingAs($this->cuenta)->post(route('portal.pagar', $contrato), ['monto' => $monto])->assertSessionHasNoErrors();

        return Pago::orderByDesc('idpago')->firstOrFail();
    }

    private function conReverb(): void
    {
        EmisorDeIndicadores::reiniciar();
        config([
            'broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.key' => 'clave', 'broadcasting.connections.reverb.secret' => 'secreto',
            'broadcasting.connections.reverb.app_id' => '1', 'broadcasting.connections.reverb.options.host' => '127.0.0.1',
        ]);
    }

    private function firma(string $contenido): string
    {
        $t = time();

        return "t={$t},v1=".hash_hmac('sha256', "{$t}.{$contenido}", self::SECRETO);
    }

    private function webhook(string $tipo, array $sesion)
    {
        $contenido = json_encode(['id' => 'evt_1', 'object' => 'event', 'type' => $tipo, 'data' => ['object' => array_merge(['object' => 'checkout.session'], $sesion)]]);

        return $this->call('POST', route('stripe.webhook'), [], [], [], ['HTTP_STRIPE_SIGNATURE' => $this->firma($contenido), 'CONTENT_TYPE' => 'application/json'], $contenido);
    }

    // ============================================ A) cuota mensual por defecto

    public function test_el_formulario_viene_con_la_cuota_mensual_y_atajos(): void
    {
        $contrato = $this->alquiler();

        $this->actingAs($this->cuenta)->get(route('portal.contrato', $contrato))->assertOk()
            ->assertSee('Cuota mensual: USD 550.00', false)
            ->assertSee('Saldo pendiente: USD 5,500.00', false)
            ->assertSee('name="monto"', false)->assertSee('value="550"', false)
            ->assertSee('Pagar cuota del mes (USD 550.00)', false)->assertSee('data-monto="550.00"', false)
            ->assertSee('Pagar saldo total (USD 5,500.00)', false)->assertSee('data-monto="5500.00"', false);
    }

    public function test_si_ya_pago_parte_de_la_cuota_se_sugiere_solo_lo_que_falta_de_ella(): void
    {
        $contrato = $this->alquiler();
        $this->pagado($contrato, 300);

        $this->assertEquals(['cuota' => 550.0, 'sugerido' => 250.0, 'saldo' => 5200.0], CuotaSugerida::para($contrato));
    }

    public function test_en_la_ultima_cuota_o_con_saldo_menor_a_la_cuota_se_sugiere_el_saldo(): void
    {
        $contrato = $this->alquiler();
        $this->pagado($contrato, 5300); // 9 cuotas + 350 de la última: faltan 200

        $r = CuotaSugerida::para($contrato);
        $this->assertEquals(200.0, $r['sugerido']);
        $this->assertEquals(200.0, $r['saldo']);

        $this->actingAs($this->cuenta)->get(route('portal.contrato', $contrato))->assertOk()
            ->assertSee('value="200"', false)->assertDontSee('Pagar saldo total', false);
    }

    public function test_sin_cronograma_venta_se_sugiere_el_saldo_y_no_hay_cuota(): void
    {
        $contrato = $this->venta();

        $this->assertEquals(['cuota' => null, 'sugerido' => 8000.0, 'saldo' => 8000.0], CuotaSugerida::para($contrato));
        $this->actingAs($this->cuenta)->get(route('portal.contrato', $contrato))->assertOk()
            ->assertSee('Saldo pendiente: USD 8,000.00', false)->assertDontSee('Cuota mensual', false)->assertSee('value="8000"', false);
    }

    public function test_el_servidor_valida_el_monto_aunque_el_navegador_mande_otra_cosa(): void
    {
        $contrato = $this->alquiler();

        foreach (['5500.01', '0.10', '0', '-5', 'abc'] as $monto) {
            $this->actingAs($this->cuenta)->post(route('portal.pagar', $contrato), ['monto' => $monto])->assertSessionHasErrors('monto');
        }
        $this->assertSame(0, Pago::count());

        // El saldo total y la cuota se aceptan.
        $this->actingAs($this->cuenta)->post(route('portal.pagar', $contrato), ['monto' => '5500'])->assertSessionHasNoErrors();
        $this->actingAs($this->cuenta)->post(route('portal.pagar', $contrato), ['monto' => '550'])->assertSessionHasNoErrors();
    }

    // ============================================ C) la demo en tiempo real: pagar la cuota confirma, emite y sube los ingresos

    public function test_pagar_solo_la_cuota_confirma_emite_el_aviso_y_sube_los_ingresos_en_esa_cuota(): void
    {
        $contrato = $this->alquiler();
        $admin = $this->admin();
        $servicio = app(IndicadoresService::class);
        $periodo = PeriodoDeIndicadores::desde('30d');
        $ingresos = fn () => array_column($servicio->paraRol($admin, $periodo)['tarjetas'], 'valor', 'clave')['ingresos'];
        $antes = $ingresos();

        $pago = $this->iniciarPago($contrato, '550');
        $this->assertSame(Pago::PENDIENTE, $pago->estado);
        $this->assertSame($antes, $ingresos(), 'un pago pendiente no cuenta como ingreso');

        $this->conReverb();
        Event::fake([IndicadoresActualizados::class]);
        $this->stripe->pagar($pago->fresh()->stripe_session_id);
        $this->actingAs($this->cuenta)->get(route('portal.tarjeta.exito', $pago).'?session_id=x')->assertRedirect(route('portal.comprobante', $pago));

        $this->assertSame(Pago::PAGADO, $pago->fresh()->estado);
        Event::assertDispatched(IndicadoresActualizados::class, fn ($e) => $e->tipo === 'pago');
        $this->assertEquals($antes + 550, $ingresos());
    }

    // ============================================ B) pagos pendientes abandonados

    public function test_el_webhook_de_checkout_vencido_pasa_el_pago_a_expirado_sin_avisar_al_panel(): void
    {
        $pago = $this->iniciarPago($this->alquiler(), '550');
        $this->conReverb();
        Event::fake([IndicadoresActualizados::class]);

        $this->webhook('checkout.session.expired', ['id' => $pago->stripe_session_id, 'client_reference_id' => (string) $pago->idpago])->assertOk();

        $this->assertSame(Pago::EXPIRADO, $pago->fresh()->estado);
        $this->assertNull($pago->fresh()->comprobante);
        Event::assertNotDispatched(IndicadoresActualizados::class);
        $this->assertDatabaseHas('bitacora', ['accion' => 'PAGO_TARJETA_EXPIRADO']);
    }

    public function test_un_evento_de_vencimiento_no_toca_un_pago_que_ya_estaba_pagado(): void
    {
        $pago = $this->iniciarPago($this->alquiler(), '550');
        $this->stripe->pagar($pago->stripe_session_id);
        $this->actingAs($this->cuenta)->get(route('portal.tarjeta.exito', $pago).'?session_id=x');

        $this->webhook('checkout.session.expired', ['id' => $pago->stripe_session_id])->assertOk();

        $this->assertSame(Pago::PAGADO, $pago->fresh()->estado);
    }

    public function test_cancelar_en_stripe_deja_el_pago_anulado_y_sin_aviso_en_vivo(): void
    {
        $pago = $this->iniciarPago($this->alquiler(), '550');
        $this->conReverb();
        Event::fake([IndicadoresActualizados::class]);

        $this->actingAs($this->cuenta)->get(route('portal.tarjeta.cancelado', $pago))->assertRedirect();

        $this->assertSame(Pago::ANULADO, $pago->fresh()->estado);
        Event::assertNotDispatched(IndicadoresActualizados::class);
    }

    public function test_el_comando_expira_los_pendientes_de_mas_de_24_horas_cuyo_checkout_vencio(): void
    {
        $contrato = $this->alquiler();
        $viejo = $this->iniciarPago($contrato, '550');
        $this->stripe->expirar($viejo->stripe_session_id);
        $this->travelTo(now()->addHours(25));
        $reciente = $this->iniciarPago($contrato, '100'); // recién iniciado: no se toca
        $this->stripe->expirar($reciente->stripe_session_id);

        $this->artisan('pagos:expirar-pendientes')->assertSuccessful();

        $this->assertSame(Pago::EXPIRADO, $viejo->fresh()->estado);
        $this->assertSame(Pago::PENDIENTE, $reciente->fresh()->estado);
    }

    public function test_el_comando_no_toca_una_sesion_que_sigue_abierta_ni_si_stripe_no_responde(): void
    {
        $contrato = $this->alquiler();
        $abierto = $this->iniciarPago($contrato, '550');
        $this->travelTo(now()->addHours(25));

        $this->artisan('pagos:expirar-pendientes')->assertSuccessful();
        $this->assertSame(Pago::PENDIENTE, $abierto->fresh()->estado);

        $this->stripe->expirar($abierto->stripe_session_id);
        $this->stripe->fallarAlConsultar = true;
        $this->artisan('pagos:expirar-pendientes')->assertSuccessful();
        $this->assertSame(Pago::PENDIENTE, $abierto->fresh()->estado);
    }

    public function test_el_comando_confirma_un_pendiente_que_en_realidad_si_se_pago(): void
    {
        $pago = $this->iniciarPago($this->alquiler(), '550');
        $this->stripe->pagar($pago->stripe_session_id);
        $this->travelTo(now()->addHours(25));

        $this->artisan('pagos:expirar-pendientes')->assertSuccessful();

        $this->assertSame(Pago::PAGADO, $pago->fresh()->estado);
        $this->assertNotNull($pago->fresh()->comprobante);
    }

    public function test_el_comando_con_id_y_simular_revisa_un_pago_puntual_sin_cambiar_nada(): void
    {
        $pago = $this->iniciarPago($this->alquiler(), '550');
        $this->stripe->expirar($pago->stripe_session_id);

        $this->artisan('pagos:expirar-pendientes', ['--id' => $pago->idpago, '--simular' => true])->assertSuccessful();
        $this->assertSame(Pago::PENDIENTE, $pago->fresh()->estado);

        // Con --id se ignora la antigüedad (el pago es de hoy) pero sigue consultando a Stripe.
        $this->artisan('pagos:expirar-pendientes', ['--id' => $pago->idpago])->assertSuccessful();
        $this->assertSame(Pago::EXPIRADO, $pago->fresh()->estado);

        $this->artisan('pagos:expirar-pendientes', ['--id' => 99999])->assertFailed();
    }

    public function test_un_pendiente_sin_sesion_de_stripe_se_expira(): void
    {
        $contrato = $this->alquiler();
        $pago = Pago::create(['idcontrato' => $contrato->idcontrato, 'monto' => 550, 'montousd' => 550, 'moneda' => 'USD', 'fechapago' => now()->subDays(3),
            'estado' => Pago::PENDIENTE, 'metodo' => Pago::TARJETA]);

        $this->artisan('pagos:expirar-pendientes')->assertSuccessful();

        $this->assertSame(Pago::EXPIRADO, $pago->fresh()->estado);
    }

    public function test_el_comando_esta_programado_cada_hora(): void
    {
        $this->artisan('schedule:list')->expectsOutputToContain('pagos:expirar-pendientes')->assertSuccessful();
    }

    public function test_los_expirados_no_cuentan_en_saldo_cronograma_ni_indicadores(): void
    {
        $contrato = $this->alquiler();
        $admin = $this->admin();
        $servicio = app(IndicadoresService::class);
        $periodo = PeriodoDeIndicadores::desde('30d');
        $ingresos = fn () => array_column($servicio->paraRol($admin, $periodo)['tarjetas'], 'valor', 'clave')['ingresos'];
        $antes = $ingresos();

        $pago = $this->iniciarPago($contrato, '550');
        $this->stripe->expirar($pago->stripe_session_id);
        $this->travelTo(now()->addHours(25));
        $this->artisan('pagos:expirar-pendientes')->assertSuccessful();

        $this->assertSame(Pago::EXPIRADO, $pago->fresh()->estado);
        $this->assertEquals(5500.0, $contrato->fresh()->saldoUsd());
        $this->assertEquals(0.0, $contrato->fresh()->totalPagadoUsd());
        $this->assertEquals($antes, $ingresos());
    }

    public function test_mis_pagos_muestra_los_intentos_sin_completar_aparte_y_sin_ser_deuda(): void
    {
        $contrato = $this->alquiler();
        $this->pagado($contrato, 550);
        $expirado = Pago::create(['idcontrato' => $contrato->idcontrato, 'monto' => 550, 'montousd' => 550, 'moneda' => 'USD', 'fechapago' => '2026-11-05 10:00:00',
            'estado' => Pago::EXPIRADO, 'metodo' => Pago::TARJETA]);

        $html = $this->actingAs($this->cuenta)->get(route('portal.contrato', $contrato))->assertOk()
            ->assertSee('Intentos sin completar (1)', false)->assertSee('no son deuda', false)->assertSee('Expirado')->getContent();

        // El intento está dentro del bloque aparte, no en la lista principal de pagos.
        $this->assertGreaterThan(strpos($html, 'Intentos sin completar'), strpos($html, '05/11/2026'));
        $this->assertStringNotContainsString('Pendiente</span>', substr($html, strpos($html, 'Mis pagos'), strpos($html, 'Intentos sin completar') - strpos($html, 'Mis pagos')));
    }

    public function test_al_abrir_el_contrato_se_cierran_los_pendientes_vencidos_de_ese_contrato(): void
    {
        $contrato = $this->alquiler();
        $pago = $this->iniciarPago($contrato, '550');
        $this->stripe->expirar($pago->stripe_session_id);
        $this->travelTo(now()->addHours(25));

        $this->actingAs($this->cuenta)->get(route('portal.contrato', $contrato))->assertOk()->assertSee('Intentos sin completar (1)', false);

        $this->assertSame(Pago::EXPIRADO, $pago->fresh()->estado);
    }
}
