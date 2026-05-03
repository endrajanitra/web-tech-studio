<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        DB::table('users')->insert([
            'full_name' => 'Administrator',
            'username'  => 'admin',
            'password'  => Hash::make('admin123'),
            'role'      => 'admin',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}