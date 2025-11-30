<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    { {
            Role::create(['name' => 'admin_bandara']);
            Role::create(['name' => 'admin_penerbangan']);
            Role::create(['name' => 'admin_booking']);
        }
    }
}
