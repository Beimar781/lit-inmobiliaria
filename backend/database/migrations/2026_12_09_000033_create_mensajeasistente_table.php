<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * MENSAJEASISTENTE (Ciclo 5 - CU32): mensajes de una conversación (del visitante y del asistente).
 * Es aditiva e idempotente: si la tabla ya existe no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('mensajeasistente')) {
            return;
        }

        Schema::create('mensajeasistente', function (Blueprint $table) {
            $table->id('idmensaje');
            $table->unsignedBigInteger('idconversacion');
            $table->string('emisor', 10);
            $table->string('texto', 1000);
            $table->text('propiedades')->nullable();
            $table->string('origen', 10)->nullable();
            $table->timestamp('fecha', 0);

            $table->index(['idconversacion', 'fecha'], 'ix_mensajeasistente_conversacion_fecha');
            $table->index('fecha', 'ix_mensajeasistente_fecha');

            $table->foreign('idconversacion', 'fk_mensajeasistente_conversacion')
                ->references('idconversacion')->on('conversacion')->cascadeOnDelete()->cascadeOnUpdate();
        });

        DB::statement("ALTER TABLE mensajeasistente ADD CONSTRAINT ck_mensajeasistente_emisor CHECK (emisor IN ('USUARIO','ASISTENTE'))");
        DB::statement("ALTER TABLE mensajeasistente ADD CONSTRAINT ck_mensajeasistente_origen CHECK (origen IS NULL OR origen IN ('IA','BASICO'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('mensajeasistente');
    }
};
