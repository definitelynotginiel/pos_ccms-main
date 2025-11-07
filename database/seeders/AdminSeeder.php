<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        // hanapin role ng admin
        $adminRole = Role::where('name', 'admin')->first();

        User::create([
            'name' => 'Czarina Atienza Tiangco',
            'email' => 'czarinaatienza@gmail.com',
            'password' => Hash::make('admin123**'),
            'role_id' => $adminRole->id, 
        ]);
    }
}
