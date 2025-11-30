<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Helpers\ApiResponse;
use App\Models\Booking;
use App\Models\Flight;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class BookingController extends Controller
{
    public function index()
    {
        try {
            $user = auth()->user();

            $bookings = Booking::with([
                'flight.fromAirport',
                'flight.toAirport'
            ])
                ->where('user_id', $user->id)
                ->get();

            if ($bookings->isEmpty()) {
                return ApiResponse::emptytaken('Anda belum melakukan booking apapun.');
            }

            $formattedbookings = $bookings->map(function ($booking) {
                return [
                    'booking_id' => $booking->id,
                    'passenger_name' => $booking->passenger_name,
                    'seat_number' => $booking->seat_number,
                    'flight_detail' => [
                        'flight_id' => $booking->flight_id,
                        'flight_code' => $booking->flight->flight_code ?? '-',
                        'from_airport' => $booking->flight->fromAirport->name ?? '-',
                        'to_airport' => $booking->flight->toAirport->name ?? '-',
                        'departure_date' => Carbon::parse($booking->flight->departure_time)->format('Y-m-d'),
                        'departure_time' => Carbon::parse($booking->flight->departure_time)->format('H:i'),
                        'arrival_date' => Carbon::parse($booking->flight->arrival_time)->format('Y-m-d'),
                        'arrival_time' => Carbon::parse($booking->flight->arrival_time)->format('H:i'),
                    ],
                    'status' => $booking->status,
                ];
            });

            return ApiResponse::success('Daftar booking berhasil diambil.', $formattedbookings);
        } catch (\Throwable $e) {
            return ApiResponse::error('Gagal mengambil data booking: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $user = Auth::user();

            $booking = Booking::with('flight.fromAirport', 'flight.toAirport')
                ->where('user_id', $user->id)
                ->where('id', $id)
                ->first();

            if (!$booking) {
                return ApiResponse::error('Booking tidak ditemukan atau akses ditolak.', 404);
            }

                $booking = [
                    'booking_id' => $booking->id,
                    'user' => [
                        'id' => $user->id,
                        'email' => $user->email,
                        'username' => $user->name
                    ],
                    'passenger_name' => $booking->passenger_name,
                    'seat_number' => $booking->seat_number,
                    'flight_detail' => [
                        'flight_id' => $booking->flight_id,
                        'flight_code' => $booking->flight->flight_code ?? '-',
                        'from_airport' => $booking->flight->fromAirport->name ?? '-',
                        'to_airport' => $booking->flight->toAirport->name ?? '-',
                        'departure_date' => Carbon::parse($booking->flight->departure_time)->format('Y-m-d'),
                        'departure_time' => Carbon::parse($booking->flight->departure_time)->format('H:i'),
                        'arrival_date' => Carbon::parse($booking->flight->arrival_time)->format('Y-m-d'),
                        'arrival_time' => Carbon::parse($booking->flight->arrival_time)->format('H:i'),
                    ],
                    'status' => $booking->status,
                ];
            return ApiResponse::success('Detail booking berhasil diambil.', $booking);
        } catch (\Exception $e) {
            return ApiResponse::error('Gagal mengambil detail booking: ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'flight_id' => 'required|exists:flights,id',
                'passenger_name' => 'required|string|max:255',
                'seat_number' => ['required', 'string', 'regex:/^[1-9][0-9]?[A-F]$/'],
            ], [
                'seat_number.regex' => 'Format seat_number tidak valid. Contoh: 1A, 12C, 23F.',
            ]);

            $exists = Booking::where('flight_id', $request->flight_id)
                ->where('seat_number', $request->seat_number)
                ->exists();

            if ($exists) {
                return ApiResponse::emptytaken('Seat number sudah diambil.');
            }

            $booking = Booking::create([
                'user_id' => auth()->id(),
                'flight_id' => $request->flight_id,
                'passenger_name' => $request->passenger_name,
                'seat_number' => $request->seat_number,
            ]);

            return ApiResponse::success('Booking berhasil dibuat.', $booking);
        } catch (\Throwable $e) {
            return ApiResponse::error('Gagal membuat booking: ' . $e->getMessage());
        }
    }

    public function destroy(Booking $booking)
    {
        try {
            $user = Auth::user();

            if ($booking->user_id !== $user->id && $user->role !== 'admin') {
                return ApiResponse::error('Akses ditolak', 403);
            }

            if ($booking->status === 'confirmed' && $user->role !== 'admin') {
                return ApiResponse::error('Booking yang sudah dikonfirmasi tidak dapat dibatalkan.', 403);
            }

            $booking->delete();

            return ApiResponse::successNodata('Booking berhasil dibatalkan.');

        } catch (\Exception $e) {
            return ApiResponse::error('Gagal membatalkan booking: ' . $e->getMessage());
        }
    }

}
