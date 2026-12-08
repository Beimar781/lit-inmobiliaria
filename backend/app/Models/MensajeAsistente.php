<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mensaje de una conversación del asistente virtual (CU32). */
class MensajeAsistente extends Model
{
    protected $table = 'mensajeasistente';
    protected $primaryKey = 'idmensaje';
    public $timestamps = false;

    public const EMISOR_USUARIO = 'USUARIO';
    public const EMISOR_ASISTENTE = 'ASISTENTE';
    public const ORIGEN_IA = 'IA';
    public const ORIGEN_BASICO = 'BASICO';

    protected $fillable = ['idconversacion', 'emisor', 'texto', 'propiedades', 'origen', 'fecha'];

    protected function casts(): array
    {
        return ['propiedades' => 'array', 'fecha' => 'datetime'];
    }

    public function conversacion(): BelongsTo
    {
        return $this->belongsTo(Conversacion::class, 'idconversacion', 'idconversacion');
    }
}
