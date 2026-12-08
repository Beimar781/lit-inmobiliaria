<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Conversación de un visitante con el asistente virtual (CU32). */
class Conversacion extends Model
{
    protected $table = 'conversacion';
    protected $primaryKey = 'idconversacion';
    public $timestamps = false;

    protected $fillable = ['token', 'preferencias', 'zona', 'fechainicio', 'fechaultima'];

    protected function casts(): array
    {
        return ['preferencias' => 'array', 'fechainicio' => 'datetime', 'fechaultima' => 'datetime'];
    }

    public function mensajes(): HasMany
    {
        return $this->hasMany(MensajeAsistente::class, 'idconversacion', 'idconversacion');
    }
}
