<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Admin::query()->firstOrCreate(
            ['email' => 'admin@derbys.test'],
            [
                'name' => 'Administrador Demo',
                'password' => 'password',
            ],
        );
    }
}
