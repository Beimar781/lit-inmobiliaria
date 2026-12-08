<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * CONVERSACION (Ciclo 5 - CU32): conversación de un visitante con el asistente virtual. No guarda datos personales:
 * el visitante se identifica con un token aleatorio que vive en su sesión.
 * Es aditiva e idempotente: si la tabla ya existe no hace nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('conversacion')) {
            return;
        }

        Schema::create('conversacion', function (Blueprint $table) {
            $table->id('idconversacion');
            $table->string('token', 64)->unique('uq_conversacion_token');
            $table->text('preferencias')->nullable();
            $table->string('zona', 100)->nullable();
            $table->timestamp('fechainicio', 0);
            $table->timestamp('fechaultima', 0);

            $table->index('fechaultima', 'ix_conversacion_fechaultima');
            $table->index('zona', 'ix_conversacion_zona');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversacion');
    }
};
