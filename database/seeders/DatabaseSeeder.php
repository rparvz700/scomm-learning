<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            OptionSeeder::class,
            CountrySeeder::class,
            AdminUserSeeder::class,
        ]);

        // Demo accounts, categories and a sample course: local/testing only, never in production.
        if (! app()->isProduction()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
