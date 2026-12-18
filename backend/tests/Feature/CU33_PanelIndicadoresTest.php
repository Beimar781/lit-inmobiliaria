<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\Cliente;
use App\Models\Contrato;
use App\Models\Conversacion;
use App\Models\Interes;
use App\Models\MensajeAsistente;
use App\Models\Pago;
use App\Models\Propiedad;
use App\Models\Resena;
use App\Models\Usuario;
use App\Models\Visita;
use App\Modules\ReportesAdministracion\CU20_GenerarReportes\ConstructorDeReportes;
use App\Modules\ReportesAdministracion\CU20_GenerarReportes\CriteriosDeReporte;
use App\Modules\ReportesAdministracion\CU33_PanelIndicadores\IndicadoresService;
use App\Modules\ReportesAdministracion\CU33_PanelIndicadores\PeriodoDeIndicadores;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** CU33: cifras del panel por rol y periodo (pasos 1 a 8). Hoy = 15/12/2026. */
class CU33_PanelIndicadoresTest extends SistemaTestCase
{
    private Usuario $admin;
    private Usuario $ana;
    private Usuario $beto;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-15 10:00:00', 'America/La_Paz'));
        $this->admin = $this->admin();
        $this->ana = $this->agente(['nombre' => 'Ana']);
        $this->beto = $this->agente(['nombre' => 'Beto']);
    }

    /**
     * Ana: 1 disponible + 1 alquilada con contrato (01/12, vence 05/01) y pago de 500; prospecto nuevo; visita realizada.
     * Beto: 1 disponible + 1 vendida con contrato (10/12) y pago de 1000 (+ 300 anulado) y de 200 en el periodo anterior.
     */
    private function escenario(): void
    {
        foreach ([[$this->ana, 'Alquiler', Propiedad::ALQUILADO, 500, '2026-12-01', '2027-01-05'], [$this->beto, 'Venta', Propiedad::VENDIDO, 1000, '2026-12-10', null]] as $i => [$agente, $tipo, $estado, $monto, $inicio, $fin]) {
            $this->propiedad(['sector' => 'Sirari'], $agente);
            $cerrada = $this->propiedad(['estadopropiedad' => $estado, 'tipopropiedad' => $tipo, 'sector' => 'Centro'], $agente);
            $cliente = (new Cliente)->forceFill(['nombre' => "Cliente {$i}", 'email' => "c{$i}@t.com", 'telefono' => '70000001', 'idusuario' => $agente->idusuario, 'estadoseguimiento' => Cliente::NUEVO, 'fecharegistro' => now()]);
            $cliente->save();
            $contrato = Contrato::create(['idpropiedad' => $cerrada->idpropiedad, 'idcliente' => $cliente->idcliente, 'idusuario' => $this->admin->idusuario,
                'tipocontrato' => $tipo, 'monto' => 5000, 'fechainicio' => $inicio, 'fechafin' => $fin, 'estado' => Contrato::VIGENTE]);
            $this->pago($contrato, $monto, "{$inicio} 11:00:00", "CP-{$i}");
            if ($agente->is($this->beto)) {
                $this->pago($contrato, 300, '2026-12-11 11:00:00', 'CP-X', Pago::ANULADO);
                $this->pago($contrato, 200, '2026-11-05 11:00:00', 'CP-Y');
            }
            Visita::create(['idpropiedad' => $cerrada->idpropiedad, 'idcliente' => $cliente->idcliente, 'fecha' => '2026-12-02', 'hora' => "1{$i}:00",
                'estado' => $agente->is($this->ana) ? Visita::REALIZADA : Visita::CANCELADA]);
            Interes::create(['idpropiedad' => $cerrada->idpropiedad, 'idcliente' => $cliente->idcliente, 'fecha' => '2026-12-03']);
            Resena::create(['idpropiedad' => $cerrada->idpropiedad, 'idcliente' => $cliente->idcliente, 'puntuacion' => $i === 0 ? 5 : 4, 'fecha' => now()]);
        }

        $c = Conversacion::create(['token' => str_repeat('a', 64), 'zona' => 'Equipetrol', 'fechainicio' => now(), 'fechaultima' => now()]);
        MensajeAsistente::create(['idconversacion' => $c->idconversacion, 'emisor' => 'USUARIO', 'texto' => 'hola', 'fecha' => now()]);
        MensajeAsistente::create(['idconversacion' => $c->idconversacion, 'emisor' => 'ASISTENTE', 'texto' => 'hola', 'origen' => 'IA', 'fecha' => now()]);
    }

    private function pago(Contrato $contrato, float $monto, string $fecha, string $comprobante, string $estado = Pago::PAGADO): void
    {
        Pago::create(['idcontrato' => $contrato->idcontrato, 'monto' => $monto, 'montousd' => $monto, 'moneda' => 'USD', 'fechapago' => $fecha,
            'comprobante' => $comprobante, 'estado' => $estado, 'metodo' => Pago::EFECTIVO, 'idusuario' => $this->admin->idusuario]);
    }

    private function datos(Usuario $usuario, array $parametros = []): array
    {
        return $this->actingAs($usuario)->getJson(route('indicadores.datos', $parametros))->assertOk()->json();
    }

    private function valores(array $datos): array
    {
        return array_column($datos['tarjetas'], 'valor', 'clave');
    }

    private function serie(array $datos, string $grafico, int $serie = 0): array
    {
        return array_combine($datos['graficos'][$grafico]['etiquetas'], $datos['graficos'][$grafico]['series'][$serie]['datos']);
    }

    public function test_paso_1_el_administrador_ve_todos_los_indicadores(): void
    {
        $this->escenario();
        $d = $this->datos($this->admin);

        $this->assertEquals(['ingresos' => 1500, 'contratos' => 2, 'prospectos' => 2, 'visitas' => 1, 'disponibles' => 2, 'calificacion' => 4.5], $this->valores($d));
        $this->assertSame(['G1', 'G2', 'G3', 'G4', 'G5', 'G6'], array_keys($d['graficos']));
        $this->assertSame(['Disponible' => 2, 'Reservado' => 0, 'Vendido' => 1, 'Alquilado' => 1], $this->serie($d, 'G1'));
        $this->assertEquals(200, $this->serie($d, 'G2')['11/2026']);
        $this->assertEquals(1500, $this->serie($d, 'G2')['12/2026']);
        $this->assertSame(2, $this->serie($d, 'G3')['Nuevo']);
        $this->assertSame(['Ana', 'Beto'], $d['graficos']['G4']['etiquetas']);
        $this->assertSame(2, $this->serie($d, 'G5')['Centro']);
        $this->assertSame(1, $this->serie($d, 'G5', 1)['Equipetrol']);
        $this->assertSame(1, $this->serie($d, 'G6')['15/12']);
        $this->assertCount(1, $d['listas']['contratos_por_vencer']);
        $this->assertSame(21, $d['listas']['contratos_por_vencer'][0]['dias']);
        $this->assertCount(4, $d['listas']['ultimas_propiedades']);
        $this->assertSame('10:00', $d['actualizado']);
        $this->actingAs($this->admin)->get(route('indicadores.index'))->assertOk()->assertSee('Ingresos del periodo');
        $this->assertSame(1, Bitacora::where('accion', 'PANEL_INDICADORES_CONSULTADO')->count());
    }

    public function test_paso_2_el_agente_ve_solo_los_suyos(): void
    {
        $this->escenario();
        $d = $this->datos($this->ana);

        $this->assertEquals(['contratos' => 1, 'prospectos' => 1, 'visitas' => 1, 'disponibles' => 1, 'calificacion' => 5], $this->valores($d));
        $this->assertSame(['G1', 'G3', 'G4', 'G5'], array_keys($d['graficos']));
        $this->assertSame(['Ana'], $d['graficos']['G4']['etiquetas']);
        $this->assertSame(1, $this->serie($d, 'G5')['Centro']);
        $this->assertCount(1, $d['graficos']['G5']['series']);
        $this->assertCount(2, $d['listas']['ultimas_propiedades']);
        $this->assertStringNotContainsString('Beto', json_encode($d));

        // El filtro por agente se ignora para el Agente.
        $this->assertEquals($this->valores($d), $this->valores($this->datos($this->ana, ['agente' => $this->beto->idusuario])));
    }

    public function test_paso_3_el_asistente_ve_solo_los_financieros(): void
    {
        $this->escenario();
        $d = $this->datos($this->asistente(), ['agente' => $this->ana->idusuario]);

        $this->assertEquals(['ingresos' => 1500, 'contratos' => 2], $this->valores($d));
        $this->assertSame(['G2'], array_keys($d['graficos']));
        $this->assertSame(['contratos_por_vencer'], array_keys($d['listas']));
    }

    public function test_paso_4_acceso_denegado_al_cliente_y_al_visitante(): void
    {
        $this->get(route('indicadores.index'))->assertRedirect(route('login'));
        $this->getJson(route('indicadores.datos'))->assertUnauthorized();

        $this->actingAs($this->cliente())->get(route('indicadores.index'))->assertForbidden();
        $this->actingAs($this->cliente())->getJson(route('indicadores.datos'))->assertForbidden();
    }

    public function test_paso_5_cambiar_el_periodo(): void
    {
        $rangos = [];
        foreach (['30d' => '2026-11-16', '90d' => '2026-09-17', '6m' => '2026-06-16', '12m' => '2025-12-16'] as $clave => $desde) {
            $d = $this->datos($this->admin, ['periodo' => $clave]);
            $this->assertSame(['clave' => $clave, 'desde' => $desde, 'hasta' => '2026-12-15'], $d['periodo']);
            $this->assertCount($clave === '12m' ? 12 : 6, $d['graficos']['G2']['etiquetas']);
        }
        $this->assertSame('30d', $this->datos($this->admin, ['periodo' => 'siglo'])['periodo']['clave']);
        $this->assertSame('30d', PeriodoDeIndicadores::desde(['x'])->clave);
    }

    public function test_paso_6_comparacion_con_el_periodo_anterior(): void
    {
        $this->escenario();
        $t = array_column($this->datos($this->admin)['tarjetas'], null, 'clave');

        $this->assertEquals([1500, 200, 650], [$t['ingresos']['valor'], $t['ingresos']['anterior'], $t['ingresos']['variacion']]);
        // Periodo anterior en cero: sin dividir por cero.
        $this->assertEquals([2, 0, 100], [$t['contratos']['valor'], $t['contratos']['anterior'], $t['contratos']['variacion']]);
        $this->assertFalse($t['disponibles']['compara']);
    }

    public function test_paso_7_las_cifras_coinciden_con_los_reportes_del_cu20(): void
    {
        $this->escenario();
        $d = $this->datos($this->admin);
        $rango = ['desde' => $d['periodo']['desde'], 'hasta' => $d['periodo']['hasta']];
        $reportes = app(ConstructorDeReportes::class);

        $pagos = $reportes->construir(CriteriosDeReporte::desdeArreglo(['tipo' => 'pagos'] + $rango), $this->admin);
        $contratos = $reportes->construir(CriteriosDeReporte::desdeArreglo(['tipo' => 'contratos'] + $rango), $this->admin);

        $this->assertEquals($pagos->totales['suma'], $this->valores($d)['ingresos']);
        $this->assertSame($contratos->totales['cantidad'], $this->valores($d)['contratos']);
    }

    public function test_paso_8_periodo_sin_datos(): void
    {
        $d = $this->datos($this->admin);

        $this->assertEquals([0, 0, 0, 0, 0, 0], array_values($this->valores($d)));
        $this->assertSame([], $d['listas']['contratos_por_vencer']);
        $this->assertSame([], $d['listas']['ultimas_propiedades']);
        $this->assertSame([], $d['graficos']['G4']['etiquetas']);
        $this->assertSame([], $d['graficos']['G5']['etiquetas']);
        $this->actingAs($this->admin)->get(route('indicadores.index'))->assertOk();
    }

    public function test_el_administrador_puede_filtrar_por_agente(): void
    {
        $this->escenario();

        $this->assertEquals(1000, $this->valores($this->datos($this->admin, ['agente' => $this->beto->idusuario]))['ingresos']);
        $this->assertEquals(500, $this->valores($this->datos($this->admin, ['agente' => $this->ana->idusuario]))['ingresos']);
        // Un id que no es de un agente se ignora.
        $this->assertEquals(1500, $this->valores($this->datos($this->admin, ['agente' => $this->admin->idusuario]))['ingresos']);
    }

    public function test_la_cache_no_mezcla_usuarios_ni_periodos(): void
    {
        $this->escenario();

        $this->assertEquals(2, $this->valores($this->datos($this->admin))['contratos']);
        $this->assertEquals(1, $this->valores($this->datos($this->ana))['contratos']);
        $this->assertSame('90d', $this->datos($this->admin, ['periodo' => '90d'])['periodo']['clave']);
        $this->assertSame('30d', $this->datos($this->admin)['periodo']['clave']);
    }

    public function test_hoy_es_la_fecha_de_bolivia(): void
    {
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-16 02:00:00', 'UTC')); // en La Paz todavía es el 15

        $this->assertSame('2026-12-15', PeriodoDeIndicadores::desde('30d')->hasta->toDateString());
    }

    public function test_el_numero_de_consultas_esta_acotado(): void
    {
        $this->escenario();
        Cache::flush();
        $consultas = 0;
        DB::listen(function () use (&$consultas) {
            $consultas++;
        });

        app(IndicadoresService::class)->paraRol($this->admin, PeriodoDeIndicadores::desde('12m'));

        $this->assertLessThanOrEqual(25, $consultas);
    }
}
