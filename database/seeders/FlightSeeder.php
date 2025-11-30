<?php

namespace Database\Seeders;

use App\Models\Flight;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class FlightSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
       Flight::insert([
            [
                'flight_code' => 'GA123',
                'airline' => 'Garuda Indonesia',
                'from_airport_id' => 1,
                'to_airport_id' => 2,
                'departure_time' => now()->addDays(1),
                'arrival_time' => now()->addDays(1)->addHours(2),
                'capacity' => 150,
            ],
            [
                'flight_code' => 'JT456',
                'airline' => 'Lion Air',
                'from_airport_id' => 2,
                'to_airport_id' => 3,
                'departure_time' => now()->addDays(2),
                'arrival_time' => now()->addDays(2)->addHours(2),
                'capacity' => 180,
            ]
        ]);
    }
}
