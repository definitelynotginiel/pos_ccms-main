<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Unahin roles
        $this->call(RoleSeeder::class);

        // Then admin user
        $this->call(AdminSeeder::class);

        // Para naman to sa seeder ng menus
        $this->call(MenusSeeder::class);
    }
}
