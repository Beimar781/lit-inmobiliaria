<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;

/** CU32: Vale, la asesora virtual, aparece solo en las páginas públicas del catálogo. La voz (paso 11) se prueba a mano. */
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
                ->assertSee('Vale · Asesora virtual')
                ->assertSee('Abrir chat con Vale')
                ->assertSee('class="vale vale-animada"', false)
                ->assertSee('js/vale.js', false)
                ->assertSee('¡Hola! ¿Buscas propiedad?')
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
        foreach (['asistente.js', 'vale.js'] as $archivo) {
            $codigo = file_get_contents(base_path('public/js/' . $archivo));

            $this->assertStringNotContainsString('innerHTML', $codigo);
            $this->assertStringNotContainsString('insertAdjacentHTML', $codigo);
        }
    }

    public function test_vale_se_presenta_con_su_nombre_y_respeta_el_movimiento_reducido(): void
    {
        $this->assertStringContainsString('Soy Vale, tu asesora virtual de LIT Inmobiliaria', \App\Modules\BusquedaConsulta\CU32_AsistenteVirtual\Plantillas::SALUDO);

        $css = file_get_contents(base_path('public/css/asistente.css'));
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        foreach (['reposo', 'saludo', 'pensando', 'hablando', 'escuchando', 'error'] as $estado) {
            $this->assertStringContainsString('data-estado="' . $estado . '"', $css);
        }

        $voz = file_get_contents(base_path('public/js/voz.js'));
        $this->assertStringContainsString('elegirVozFemenina', $voz);
        $this->assertStringContainsString('elegirVoz:', $voz); // la que usan los reportes (CU20) sigue igual
    }

    public function test_vale_es_de_cuerpo_completo_con_la_cabeza_de_la_ilustracion_y_el_chat_es_un_globo(): void
    {
        $this->propiedad();

        $html = $this->get(route('catalogo.index'))->assertOk()->getContent();

        // Vale de cuerpo completo: cuerpo en SVG (falda lápiz, medias, tacones, credencial y tablet) con la cabeza de la ilustración aportada (recortes en public/img).
        foreach (['v-cuerpo', 'v-piernas', 'v-torso', 'v-brazo-izq', 'v-brazo-der', 'v-falda', 'v-media', 'v-parpado-ojo', 'v-boca-abierta'] as $parte) {
            $this->assertStringContainsString('class="' . $parte . '"', $html, "falta {$parte}");
        }
        $this->assertStringContainsString('v-cabeza"', $html);
        $this->assertStringContainsString('v-cabeza-frente"', $html);
        $this->assertStringContainsString('>LIT</text>', $html);
        $this->assertStringContainsString('<title>Vale, asesora virtual de LIT Inmobiliaria</title>', $html);
        foreach (['vale-cabeza.png', 'vale-pelo.png', 'vale-sm.png'] as $imagen) {
            $this->assertStringContainsString('img/' . $imagen, $html);
            $this->assertFileExists(base_path('public/img/' . $imagen));
        }

        // Vale de pie, controles del chat en el globo, minimizar, ocultar y volver a llamarla.
        foreach (['asistente-figura', 'asistente-abrir', 'asistente-panel', 'asistente-cerrar', 'asistente-ocultar', 'asistente-ocultar-vale', 'asistente-llamar',
            'asistente-nueva', 'asistente-microfono', 'asistente-enviar', 'asistente-texto', 'asistente-mensajes', 'asistente-chips'] as $id) {
            $this->assertStringContainsString('id="' . $id . '"', $html, "falta #{$id}");
        }
        $this->assertStringContainsString('aria-label="Ocultar a Vale"', $html);
        $this->assertStringContainsString('aria-label="Minimizar el chat con Vale"', $html);
        $this->assertStringContainsString('<template id="asistente-mini">', $html);
        $this->assertStringContainsString('vale-cara', $html);
    }

    public function test_el_estilo_dibuja_el_globo_con_colita_responde_en_celular_y_solo_anima_transform_y_opacidad(): void
    {
        $css = file_get_contents(base_path('public/css/asistente.css'));

        $this->assertStringContainsString('.asistente-panel::after', $css);   // la colita que apunta a Vale
        $this->assertStringContainsString('max-width: 575px', $css);
        $this->assertStringContainsString('safe-area-inset', $css);
        $this->assertStringContainsString('vale-oculta', $css);
        // Nada de animar propiedades que provocan reflujo.
        preg_match_all('/@keyframes[^{]+\{(.*?)\n(?=@keyframes|\n|\/\*)/s', $css, $bloques);
        foreach ($bloques[1] as $bloque) {
            $this->assertDoesNotMatchRegularExpression('/\b(width|height|top|left|margin|padding)\s*:/', $bloque);
        }
    }

    public function test_vale_puede_ocultarse_y_volver_a_llamarse_sin_tocar_la_conversacion(): void
    {
        $js = file_get_contents(base_path('public/js/vale.js'));

        $this->assertStringContainsString('vale_oculta', $js);
        $this->assertStringContainsString('asistente-llamar', $js);
        $this->assertStringContainsString('asistente-ocultar', $js);
        // El chat sigue usando los mismos servicios: el JS no cambió de rutas.
        $asistente = file_get_contents(base_path('public/js/asistente.js'));
        $this->assertStringContainsString('dataset.urlMensaje', $asistente);
        $this->assertStringContainsString('dataset.urlConversacion', $asistente);
    }
}
