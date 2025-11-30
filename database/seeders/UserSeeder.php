<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // bandara
        $admin_airport = User::firstOrCreate(
            ['email' => 'adminStatus@example.com'],
            [
                'name' => 'adminastatus',
                'password' => Hash::make('123123123'),
            ]
        );
        $admin_airport->assignRole(['admin_booking']);
    }
}
