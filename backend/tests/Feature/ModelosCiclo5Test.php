<?php

namespace Tests\Feature;

use App\Models\Conversacion;
use App\Models\MensajeAsistente;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Tablas, modelos y depuración del Ciclo 5: conversacion y mensajeasistente (CU32). */
class ModelosCiclo5Test extends SistemaTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-15 10:00:00', 'America/La_Paz'));
    }

    private function conversacion(array $datos = []): Conversacion
    {
        static $n = 0;
        $n++;

        return Conversacion::create(array_merge([
            'token' => str_pad("t{$n}", 64, 'x'), 'preferencias' => ['zona' => 'Equipetrol'], 'zona' => 'Equipetrol',
            'fechainicio' => now(), 'fechaultima' => now(),
        ], $datos));
    }

    private function mensaje(Conversacion $c, array $datos = []): MensajeAsistente
    {
        return MensajeAsistente::create(array_merge([
            'idconversacion' => $c->idconversacion, 'emisor' => MensajeAsistente::EMISOR_USUARIO, 'texto' => 'hola', 'fecha' => now(),
        ], $datos));
    }

    private function debeFallar(callable $operacion): void
    {
        try {
            DB::transaction($operacion);
        } catch (QueryException) {
            $this->addToAssertionCount(1);

            return;
        }

        $this->fail('La base de datos debía rechazar la operación.');
    }

    public function test_conversacion_y_mensajes_se_relacionan_en_ambos_sentidos(): void
    {
        $c = $this->conversacion();
        $this->mensaje($c);
        $this->mensaje($c, ['emisor' => MensajeAsistente::EMISOR_ASISTENTE, 'origen' => MensajeAsistente::ORIGEN_IA, 'propiedades' => [3, 5]]);

        $this->assertCount(2, $c->mensajes);
        $this->assertSame(['zona' => 'Equipetrol'], $c->fresh()->preferencias);
        $ultimo = $c->mensajes()->orderByDesc('idmensaje')->first();
        $this->assertSame([3, 5], $ultimo->propiedades);
        $this->assertTrue($ultimo->conversacion->is($c));
    }

    public function test_el_token_de_conversacion_es_unico(): void
    {
        $c = $this->conversacion();

        $this->debeFallar(fn () => $this->conversacion(['token' => $c->token]));
    }

    public function test_borrar_una_conversacion_borra_sus_mensajes(): void
    {
        $c = $this->conversacion();
        $this->mensaje($c);
        $c->delete();

        $this->assertSame(0, MensajeAsistente::count());
    }

    public function test_emisor_u_origen_invalido_se_rechaza(): void
    {
        $c = $this->conversacion();

        $this->debeFallar(fn () => $this->mensaje($c, ['emisor' => 'OTRO']));
        $this->debeFallar(fn () => $this->mensaje($c, ['origen' => 'OTRO']));
        $this->assertSame(0, MensajeAsistente::count());
    }

    public function test_depurar_borra_solo_lo_antiguo(): void
    {
        $vieja = $this->conversacion(['fechaultima' => now()->subDays(31)]);
        $this->mensaje($vieja);
        $reciente = $this->conversacion(['fechaultima' => now()->subDays(29)]);

        $this->assertSame(0, Artisan::call('asistente:depurar'));
        $this->assertStringContainsString(': 1', Artisan::output());
        $this->assertSame([$reciente->idconversacion], Conversacion::pluck('idconversacion')->all());
        $this->assertSame(0, MensajeAsistente::count());
    }

    public function test_las_migraciones_son_idempotentes(): void
    {
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));

        foreach (['2026_12_09_000032_create_conversacion_table', '2026_12_09_000033_create_mensajeasistente_table'] as $nombre) {
            (require database_path("migrations/{$nombre}.php"))->up();
        }

        $this->assertTrue(Schema::hasTable('conversacion'));
        $this->assertTrue(Schema::hasTable('mensajeasistente'));
    }
}
