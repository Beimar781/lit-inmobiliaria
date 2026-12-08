<?php

namespace Tests\Feature;

use App\Models\Usuario;
use App\Services\InstantaneaDatos;
use App\Support\DatosDemo\GeneradorSqlDemo;
use App\Support\DatosDemo\MarcasDemo;
use App\Support\DatosDemo\PlanDeDatosCiclo5;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Datos ficticios del Ciclo 5: php artisan demo:poblar-reportes --ciclo5.
 * La fecha de las pruebas se fija en el 08/12/2026 (hora de Bolivia).
 */
class DatosDemoCiclo5Test extends SistemaTestCase
{
    private const HOY = '2026-12-08';

    private const TABLAS = ['propietario', 'ubicacion', 'propiedad', 'historial', 'cliente', 'interes', 'visita', 'contrato', 'pago', 'tipopago',
        'resena', 'conversacion', 'mensajeasistente', 'usuario'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse(self::HOY . ' 20:00:00', 'America/La_Paz'));
        config(['services.ia.key' => null]);

        foreach (['Departamento', 'Casa', 'Oficina', 'Terreno', 'Local Comercial'] as $categoria) {
            $this->categoria($categoria);
        }
        $this->admin();
        $this->asistente();
        foreach (['Uno', 'Dos', 'Tres', 'Cuatro', 'Cinco'] as $numero) {
            $this->agente(['nombre' => "Agente {$numero}"]);
        }
    }

    private function conteos(): array
    {
        return collect(self::TABLAS)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }

    private function poblar(array $opciones = ['--ciclo5' => true]): void
    {
        $this->artisan('demo:poblar-reportes', ['--hoy' => self::HOY] + $opciones)->assertSuccessful();
    }

    public function test_agrega_lo_esperado_y_todo_queda_marcado_como_demo(): void
    {
        $real = $this->propiedad(['titulo' => 'Casa real'], Usuario::where('nombre', 'Agente Uno')->firstOrFail());
        $antes = $this->conteos();

        $this->poblar();

        $nuevos = fn (string $t) => DB::table($t)->count() - $antes[$t];
        $this->assertSame(1, $nuevos('propietario'));
        $this->assertSame(8, $nuevos('propiedad'));
        $this->assertSame(16, $nuevos('cliente'));
        $this->assertSame(3, $nuevos('contrato'));
        $this->assertSame(20, $nuevos('pago'));
        $this->assertSame(16, $nuevos('visita'));
        $this->assertSame(13, $nuevos('interes'));
        $this->assertSame(3, $nuevos('resena'));
        $this->assertSame(60, $nuevos('conversacion'));
        $this->assertSame(180, $nuevos('mensajeasistente'));
        $this->assertSame(0, $nuevos('usuario'));

        // Marcas
        $idsDemo = DB::table('propiedad')->whereIn('idpropietario', DB::table('propietario')->where('nombre', 'like', MarcasDemo::PREFIJO_CICLO5 . '%')->select('idpropietario'))->pluck('idpropiedad');
        $this->assertCount(8, $idsDemo);
        $this->assertNotContains($real->idpropiedad, $idsDemo->all());
        $this->assertSame(16, DB::table('cliente')->where('email', 'like', '%' . MarcasDemo::DOMINIO_CICLO5)->count());
        $this->assertSame(60, DB::table('conversacion')->where('token', 'like', MarcasDemo::PREFIJO_TOKEN . '%')->count());
        foreach (['contrato', 'visita', 'interes', 'resena'] as $tabla) {
            $this->assertSame(0, DB::table($tabla)->whereNotIn('idpropiedad', $idsDemo)->count(), $tabla);
        }

        // 5 disponibles nuevas en zonas distintas y 3 rebajas
        $nuevas = DB::table('propiedad')->whereIn('idpropiedad', $idsDemo)->where('estadopropiedad', 'DISPONIBLE')
            ->where('fecharegistro', '>=', CarbonImmutable::parse(self::HOY)->subDays(20))->pluck('sector');
        $this->assertCount(5, $nuevas->unique());
        $this->assertSame(3, DB::table('historial')->whereIn('idpropiedad', $idsDemo)->where('tipo', 'MODIFICACION')->count());

        // Pagos en cada uno de los últimos 12 meses, y embudo y visitas completos
        $meses = DB::table('pago')->where('estado', 'PAGADO')->pluck('fechapago')->map(fn ($f) => substr($f, 0, 7))->unique();
        foreach (range(0, 5) as $atras) {
            $this->assertContains(CarbonImmutable::parse(self::HOY)->startOfMonth()->subMonths($atras)->format('Y-m'), $meses->all());
        }
        $this->assertCount(5, DB::table('cliente')->distinct()->pluck('estadoseguimiento'));
        $this->assertCount(3, DB::table('visita')->distinct()->pluck('estado'));

        // La zona más consultada es Equipetrol y no hay datos personales en los mensajes
        $zonas = DB::table('conversacion')->selectRaw('zona, count(*) as total')->groupBy('zona')->orderByDesc('total')->pluck('zona');
        $this->assertSame('Equipetrol', $zonas->first());
        $this->assertSame(0, DB::table('mensajeasistente')->where('texto', 'like', '%@%')->count());
    }

    public function test_ejecutarlo_dos_veces_no_duplica(): void
    {
        $this->poblar();
        $despues = $this->conteos();

        $this->poblar();

        $this->assertSame($despues, $this->conteos());
    }

    public function test_quitar_deja_la_base_como_estaba_y_respeta_lo_del_ciclo_4(): void
    {
        $this->poblar([]); // datos demo del Ciclo 4
        $conCiclo4 = $this->conteos();

        $this->poblar();
        $this->artisan('demo:poblar-reportes', ['--ciclo5' => true, '--quitar' => true])->assertSuccessful();

        $this->assertSame($conCiclo4, $this->conteos());
        $this->assertFalse(MarcasDemo::existeCiclo5());
        $this->assertTrue(MarcasDemo::existeCiclo4());

        // --quitar sin --ciclo5 borra todo lo demo, también lo del Ciclo 5
        $this->poblar();
        $this->artisan('demo:poblar-reportes', ['--quitar' => true])->assertSuccessful();
        $this->assertFalse(MarcasDemo::existen());
        $this->assertSame(0, DB::table('propiedad')->count());
        $this->assertSame(0, DB::table('mensajeasistente')->count());
    }

    public function test_los_datos_demo_y_las_conversaciones_no_entran_al_archivo_compartido(): void
    {
        $this->poblar();

        $this->artisan('datos:exportar')->expectsOutputToContain('Hay datos demo en la base')->assertFailed();

        $tablas = (new InstantaneaDatos())->tablas();
        $this->assertNotContains('conversacion', $tablas);
        $this->assertNotContains('mensajeasistente', $tablas);
    }

    public function test_con_los_datos_cargados_el_panel_no_tiene_cifras_en_cero_y_el_asistente_muestra_novedades(): void
    {
        $this->poblar();
        $admin = Usuario::whereHas('rol', fn ($q) => $q->where('nombre', 'Administrador'))->firstOrFail();

        $datos = $this->actingAs($admin)->getJson(route('indicadores.datos', ['periodo' => '30d']))->assertOk()->json();

        foreach ($datos['tarjetas'] as $tarjeta) {
            $this->assertGreaterThan(0, (float) $tarjeta['valor'], $tarjeta['titulo']);
        }
        $this->assertCount(6, $datos['graficos']);
        foreach ($datos['graficos'] as $clave => $grafico) {
            $this->assertGreaterThan(0, array_sum(array_merge(...array_column($grafico['series'], 'datos'))), $clave);
        }
        $this->assertGreaterThanOrEqual(2, count($datos['listas']['contratos_por_vencer']));

        $this->post(route('logout'));
        $respuesta = $this->postJson(route('asistente.mensaje'), ['mensaje' => '¿Qué hay nuevo?'])->assertOk();
        $this->assertGreaterThanOrEqual(3, count($respuesta->json('propiedades')));
    }

    public function test_el_script_sql_solo_menciona_las_marcas_del_ciclo_5(): void
    {
        $generador = new GeneradorSqlDemo();
        $hoy = CarbonImmutable::parse(self::HOY);

        $poblar = $generador->poblarCiclo5((new PlanDeDatosCiclo5($hoy))->construir(), $hoy);
        $this->assertStringContainsString('Los datos demo del Ciclo 5 ya existen', $poblar);
        $this->assertStringNotContainsString('Ya existen datos demo.', $poblar);
        $this->assertSame(1, substr_count($poblar, 'BEGIN;'));
        $this->assertSame(60, substr_count($poblar, 'INSERT INTO conversacion '));

        $quitar = $generador->quitar(true);
        $this->assertStringContainsString("LIKE 'DEMO - C5 %'", $quitar);
        $this->assertStringContainsString("LIKE '%.c5@demo.lit.test'", $quitar);
        $this->assertStringNotContainsString("LIKE 'DEMO - %'", $quitar);
        $this->assertStringNotContainsString("LIKE '%@demo.lit.test'", $quitar);
    }
}
