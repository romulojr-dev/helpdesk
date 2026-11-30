<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(config('helpdesk.demo_mode') ? DemoSeeder::class : CatalogSeeder::class);
    }
}
