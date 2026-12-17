<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Cadastros iniciais, válidos em qualquer ambiente. A massa de demonstração é o `DemoSeeder`. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogSeeder::class);
    }
}
