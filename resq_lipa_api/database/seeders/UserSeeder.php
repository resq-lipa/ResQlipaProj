<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'full_name' => 'System Administrator',
            'username' => 'resqlipa',
            'email' => 'admin@resqlipa.com',
            'phone_number' => '09123456789',
            'barangay' => 'Lipa City',
            'role' => 'admin',
            'account_status' => 'active',
            'password' => Hash::make('resqlipaadmin')
        ]);

        User::create([
            'full_name' => 'Juan Dela Cruz',
            'username' => 'juan',
            'email' => 'juan@email.com',
            'phone_number' => '09111111111',
            'barangay' => 'Barangay 1',
            'role' => 'official',
            'account_status' => 'active',
            'password' => Hash::make('password')
        ]);

        User::create([
            'full_name' => 'Maria Santos',
            'username' => 'maria',
            'email' => 'maria@email.com',
            'phone_number' => '09222222222',
            'barangay' => 'Barangay 2',
            'role' => 'resident',
            'account_status' => 'active',
            'password' => Hash::make('password')
        ]);
    }
}