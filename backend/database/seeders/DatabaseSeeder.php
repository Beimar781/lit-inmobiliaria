<?php

namespace Database\Seeders;

use App\Services\EmisorDeIndicadores;
use App\Services\InstantaneaDatos;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Sembrar datos no debe avisar al panel de indicadores en tiempo real (solo limpia su caché al terminar).
        EmisorDeIndicadores::sinAvisos(fn () => $this->sembrar());
    }

    private function sembrar(): void
    {
        // Si existe el archivo del equipo (database/datos), todos parten de los mismos usuarios, propiedades,
        // fotos y bitácora. Las pruebas automáticas, y quien no tenga ese archivo, usan los datos de ejemplo.
        if (! app()->runningUnitTests() && (new InstantaneaDatos())->existe()) {
            $this->call(DatosCompartidosSeeder::class);

            return;
        }

        $this->call([
            RolSeeder::class,
            UsuarioSeeder::class,
            CatalogoSeeder::class,
            PropiedadSeeder::class,
            ClienteSeeder::class,
        ]);
    }
}
