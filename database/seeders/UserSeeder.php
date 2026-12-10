<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'SDAO Admin',
            'email' => 'admin@sdao.nu-laguna.edu.ph',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'name' => 'Maria Santos',
            'email' => 'maria@sdao.nu-laguna.edu.ph',
            'password' => Hash::make('password'),
        ]);

        User::create([
            'name' => 'Juan Reyes',
            'email' => 'juan@sdao.nu-laguna.edu.ph',
            'password' => Hash::make('password'),
        ]);
    }
}
