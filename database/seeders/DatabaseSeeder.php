<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@dormcommunity.com'],
            [
                'name'     => 'Dorm Admin',
                'password' => Hash::make('admin123'),
                'role'     => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'resident@dormcommunity.com'],
            [
                'name'     => 'Demo Resident',
                'password' => Hash::make('resident123'),
                'role'     => 'resident',
            ]
        );
    }
}