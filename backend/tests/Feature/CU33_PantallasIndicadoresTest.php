<?php

namespace Tests\Feature;

use App\Models\Rol;

/** CU33: pantalla del panel de indicadores (la parte visual se revisa a mano). */
class CU33_PantallasIndicadoresTest extends SistemaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-15 10:00:00', 'America/La_Paz'));
    }

    private function pagina(string $rol, array $parametros = []): string
    {
        return $this->actingAs($this->usuario($rol))->get(route('indicadores.index', $parametros))->assertOk()->getContent();
    }

    /** @return string[] */
    private function enlaces(string $html): array
    {
        preg_match_all('/href="([^"]*reportes\/generar[^"]*)"/', $html, $m);

        return array_map('html_entity_decode', $m[1]);
    }

    public function test_cada_rol_ve_sus_tarjetas_y_lienzos(): void
    {
        $esperado = [
            Rol::ADMINISTRADOR => [['ingresos', 'contratos', 'prospectos', 'visitas', 'disponibles', 'calificacion'], ['G1', 'G2', 'G3', 'G4', 'G5', 'G6']],
            Rol::AGENTE => [['contratos', 'prospectos', 'visitas', 'disponibles', 'calificacion'], ['G1', 'G3', 'G4', 'G5']],
            Rol::ASISTENTE => [['ingresos', 'contratos'], ['G2']],
        ];

        foreach ($esperado as $rol => [$tarjetas, $graficos]) {
            $html = $this->pagina($rol);
            preg_match_all('/data-clave="(\w+)"/', $html, $t);
            preg_match_all('/<canvas id="ind-(G\d)"/', $html, $g);
            $this->assertSame($tarjetas, $t[1], $rol);
            $this->assertSame($graficos, $g[1], $rol);
        }
    }

    public function test_chartjs_es_local_y_no_se_carga_nada_externo(): void
    {
        $html = $this->pagina(Rol::ADMINISTRADOR);

        $this->assertStringContainsString('vendor/chartjs/chart.umd.min.js', $html);
        $this->assertFileExists(base_path('public/vendor/chartjs/chart.umd.min.js'));
        $this->assertFileExists(base_path('public/vendor/chartjs/LICENSE.txt'));
        preg_match_all('/<(?:script[^>]*src|link[^>]*href)="([^"]+)"/', $html, $m);
        foreach ($m[1] as $recurso) {
            $this->assertStringStartsWith(url('/'), $recurso);
        }
    }

    public function test_el_panel_de_inicio_muestra_la_tarjeta_a_esos_roles_y_no_al_cliente(): void
    {
        foreach ([Rol::ADMINISTRADOR, Rol::AGENTE, Rol::ASISTENTE] as $rol) {
            $this->actingAs($this->usuario($rol))->get(route('panel'))->assertSee('Panel de indicadores')->assertSee(route('indicadores.index'), false);
        }
        $this->actingAs($this->cliente())->get(route('panel'))->assertDontSee('Panel de indicadores');
    }

    public function test_los_datos_json_tienen_la_forma_esperada_y_coinciden_con_la_vista(): void
    {
        $this->propiedad();
        $admin = $this->admin();
        $json = $this->actingAs($admin)->getJson(route('indicadores.datos'))
            ->assertJsonStructure(['tarjetas' => [['clave', 'titulo', 'valor', 'anterior', 'variacion', 'formato']], 'graficos' => ['G1' => ['etiquetas', 'series']], 'listas', 'actualizado'])
            ->json();

        $html = $this->actingAs($admin)->get(route('indicadores.index'))->getContent();
        preg_match('/data-datos="([^"]*)"/', $html, $m);

        $this->assertEquals($json['tarjetas'], json_decode(html_entity_decode($m[1], ENT_QUOTES), true)['tarjetas']);
    }

    public function test_paso_9_enlaces_a_los_reportes_detallados(): void
    {
        foreach ([Rol::ADMINISTRADOR, Rol::AGENTE, Rol::ASISTENTE] as $rol) {
            $enlaces = $this->enlaces($this->pagina($rol));
            $this->assertNotEmpty($enlaces, $rol);
            foreach ($enlaces as $url) {
                $this->actingAs($this->usuario($rol))->get($url)->assertOk();
            }
        }

        $admin = implode(' ', $this->enlaces($this->pagina(Rol::ADMINISTRADOR)));
        $this->assertStringContainsString('tipo=pagos&estado=PAGADO&desde=2026-11-16&hasta=2026-12-15', $admin);
        $this->assertStringContainsString('tipo=visitas&estado=REALIZADA&desde=2026-11-16&hasta=2026-12-15', $admin);
        $this->assertStringContainsString('tipo=propiedades&estado=DISPONIBLE', $admin);
    }

    public function test_la_vista_marca_el_periodo_y_el_agente_de_la_url(): void
    {
        $agente = $this->agente(['nombre' => 'Ana Agente']);
        $html = $this->pagina(Rol::ADMINISTRADOR, ['periodo' => '12m', 'agente' => $agente->idusuario]);

        $this->assertMatchesRegularExpression('/value="12m"\s+selected/', $html);
        $this->assertMatchesRegularExpression('/value="' . $agente->idusuario . '"\s+selected/', $html);
        $this->assertStringContainsString("idagente={$agente->idusuario}", implode(' ', $this->enlaces($html)));
        $this->assertStringNotContainsString('name="agente"', $this->pagina(Rol::AGENTE));
    }
}
