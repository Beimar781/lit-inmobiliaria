<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

/** CU32: el chat flotante aparece solo en las páginas públicas del catálogo. La voz (paso 11) se prueba a mano. */
class CU32_InterfazAsistenteTest extends SistemaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.ia.key' => null]);
        Http::fake();
    }

    public function test_el_catalogo_y_la_ficha_incluyen_el_asistente(): void
    {
        $propiedad = $this->propiedad();

        foreach ([route('catalogo.index'), route('catalogo.detalle', $propiedad)] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('id="asistente-abrir"', false)
                ->assertSee('id="asistente-panel"', false)
                ->assertSee('js/asistente.js', false)
                ->assertSee('css/asistente.css', false)
                ->assertSee('data-csrf="', false)
                ->assertSee('maxlength="300"', false)
                ->assertSee('Asistente LIT')
                ->assertSee('Tu navegador no permite dictado por voz.');
        }
    }

    public function test_el_login_el_panel_y_las_pantallas_internas_no_lo_incluyen(): void
    {
        $this->get(route('login'))->assertOk()->assertDontSee('asistente-panel', false);

        $admin = $this->admin();
        foreach (['panel', 'propiedades.index', 'reportes.index', 'bitacora.index'] as $ruta) {
            $this->actingAs($admin)->get(route($ruta))->assertOk()->assertDontSee('asistente-panel', false);
        }
    }

    public function test_las_rutas_responden_json_a_un_visitante(): void
    {
        $this->assertGuest();
        $this->postJson(route('asistente.mensaje'), ['mensaje' => 'hola'])->assertOk()->assertJsonStructure(['respuesta', 'propiedades', 'sugerencias', 'preferencias', 'intencion', 'origen']);
        $this->getJson(route('asistente.conversacion'))->assertOk()->assertJsonStructure(['mensajes', 'preferencias', 'saludo', 'sugerencias']);
        $this->postJson(route('asistente.reiniciar'))->assertOk()->assertJsonStructure(['respuesta', 'sugerencias']);
    }

    public function test_los_reportes_siguen_usando_la_voz_compartida(): void
    {
        $this->actingAs($this->admin())->get(route('reportes.index'))->assertOk()
            ->assertSee('js/voz.js', false)->assertSee('window.LitVoz.elegirVoz', false);
    }

    public function test_el_javascript_nunca_inserta_html(): void
    {
        $codigo = file_get_contents(base_path('public/js/asistente.js'));

        $this->assertStringNotContainsString('innerHTML', $codigo);
        $this->assertStringNotContainsString('insertAdjacentHTML', $codigo);
    }
}
