<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run()
    {
        User::create([
            'nom' => 'Garay',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('123456'),
        ]);

        User::create([
            'nom' => 'Khouke',
            'email' => 'admin@pharamcie.com',
            'password' => Hash::make('123456'),
        ]);

        User::create([
            'nom' => 'cheikh',
            'email' => 'admin1@gmail.com',
            'password' => Hash::make('123456'),
        ]);
    }
}