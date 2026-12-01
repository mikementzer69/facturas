<?php

namespace Database\Seeders;

use App\Models\IssuerSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@facturas.sv'],
            [
                'name' => 'Administrador',
                'password' => Hash::make('admin1234'),
            ]
        );

        IssuerSetting::current();
    }
}
