<?php

namespace Database\Seeders;

use App\Models\Station;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Carga estaciones de ejemplo. Reemplazalas por la lista real
     * desde el panel (Estaciones) o editando este archivo antes de publicar.
     */
    public function run(): void
    {
        if (Station::exists()) {
            return;
        }

        foreach ([
            ['name' => 'Estación Central', 'city' => 'Asunción'],
            ['name' => 'Estación San Lorenzo', 'city' => 'San Lorenzo'],
            ['name' => 'Estación Luque', 'city' => 'Luque'],
        ] as $station) {
            Station::create($station);
        }
    }
}
