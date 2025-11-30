<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Flight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use App\Helpers\ApiResponse;

class FlightController extends Controller
{
    public function index()
    {
        try {
            $flights = Flight::with(['fromAirport', 'toAirport'])->get();

            $data = $flights->map(function ($flight) {
                return [
                    'id_penerbangan' => $flight->id,
                    'airline' => $flight->airline,
                    'flight_code' => $flight->flight_code,
                    'from_airport' => [
                        'id' => $flight->fromAirport->id,
                        'name' => optional($flight->fromAirport)->name,
                        'code' => optional($flight->fromAirport)->code,
                    ],
                    'to_airport' => [
                        'id' => $flight->toAirport->id,
                        'name' => optional($flight->toAirport)->name,
                        'code' => optional($flight->toAirport)->code,
                    ],
                ];
            });

            return ApiResponse::success('Daftar penerbangan berhasil diambil.', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Gagal mengambil daftar penerbangan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $flight = Flight::with(['fromAirport', 'toAirport'])->findOrFail($id);

                $data = [
                    'id_penerbangan' => $flight->id,
                    'airline' => $flight->airline,
                    'flight_code' => $flight->flight_code,
                    'departure_date' => Carbon::parse($flight->departure_time)->format('d F Y'),
                    'departure_time' => Carbon::parse($flight->departure_time)->format('H:i'),
                    'arrival_date' => Carbon::parse($flight->arrival_time)->format('d F Y'),
                    'arrival_time' => Carbon::parse($flight->arrival_time)->format('H:i'),
                    'capacity' => $flight->capacity,
                    'from_airport' => [
                        'name' => optional($flight->fromAirport)->name,
                        'code' => optional($flight->fromAirport)->code,
                    ],
                    'to_airport' => [
                        'name' => optional($flight->toAirport)->name,
                        'code' => optional($flight->toAirport)->code,
                    ],
                ];
                return ApiResponse::success('Berhasil mengambil detail penerbangan', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Gagal mengambil detail penerbangan: ' . $e->getMessage());
        }
    }
}
