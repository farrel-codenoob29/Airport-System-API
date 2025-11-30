<?php

namespace Database\Seeders;

use App\Models\Booking;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Booking::insert([
            [
                'user_id' => 2,
                'flight_id' => 1,
                'passenger_name' => 'Budi Santoso',
                'seat_number' => '12A',
                'status' => 'confirmed',
            ],
            [
                'user_id' => 2,
                'flight_id' => 2,
                'passenger_name' => 'Andi Wijaya',
                'seat_number' => '14B',
                'status' => 'pending',
            ]
        ]);
    }
}
