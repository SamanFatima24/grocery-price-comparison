<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Demo accounts — change these passwords before deploying anywhere public.
        User::updateOrCreate(['email' => 'admin@grocery.test'], [
            'name' => 'System Administrator', 'password' => 'password', 'role' => User::ROLE_ADMIN,
        ]);
        User::updateOrCreate(['email' => 'owner@grocery.test'], [
            'name' => 'Demo Store Owner', 'password' => 'password', 'role' => User::ROLE_STORE_OWNER, 'phone' => '0300-0000000',
        ]);
        User::updateOrCreate(['email' => 'customer@grocery.test'], [
            'name' => 'Demo Customer', 'password' => 'password', 'role' => User::ROLE_CUSTOMER,
        ]);
    }
}
