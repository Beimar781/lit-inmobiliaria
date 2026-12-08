<?php

namespace App\Support\DatosDemo;

use Illuminate\Support\Facades\DB;

/** Cómo se reconocen los datos ficticios (demo) para poder borrarlos sin tocar los reales. */
final class MarcasDemo
{
    /** Los propietarios demo empiezan con este texto; de ellos cuelgan las propiedades demo. */
    public const PREFIJO_PROPIETARIO = 'DEMO - ';

    /** Los clientes demo tienen un correo de este dominio (y nunca una cuenta de acceso). */
    public const DOMINIO_CLIENTE = '@demo.lit.test';

    /** Marcas propias del Ciclo 5 (dentro de las anteriores), para poder quitar solo lo suyo. */
    public const PREFIJO_CICLO5 = 'DEMO - C5 ';
    public const DOMINIO_CICLO5 = '.c5@demo.lit.test';
    public const PREFIJO_TOKEN = 'demo-c5-';

    public static function existeCiclo5(): bool
    {
        return DB::table('propietario')->where('nombre', 'like', self::PREFIJO_CICLO5 . '%')->exists()
            || DB::table('conversacion')->where('token', 'like', self::PREFIJO_TOKEN . '%')->exists();
    }

    /** Datos demo del Ciclo 4 (sin contar los del Ciclo 5). */
    public static function existeCiclo4(): bool
    {
        return DB::table('propietario')->where('nombre', 'like', self::PREFIJO_PROPIETARIO . '%')
                ->where('nombre', 'not like', self::PREFIJO_CICLO5 . '%')->exists()
            || DB::table('cliente')->where('email', 'like', '%' . self::DOMINIO_CLIENTE)
                ->where('email', 'not like', '%' . self::DOMINIO_CICLO5)->exists();
    }

    public static function existen(): bool
    {
        return DB::table('propietario')->where('nombre', 'like', self::PREFIJO_PROPIETARIO . '%')->exists()
            || DB::table('cliente')->where('email', 'like', '%' . self::DOMINIO_CLIENTE)->exists()
            || DB::table('conversacion')->where('token', 'like', self::PREFIJO_TOKEN . '%')->exists();
    }
}