<?php

namespace Tests\Support;

use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\Seeder;

/** Seeds roles, settings, admin and the complete demo data set (two colleges, full workflow) once per test run. */
class FullDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([DatabaseSeeder::class, DemoDataSeeder::class]);
        auth()->logout();
    }
}
