<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\Booking;
use App\Http\Controllers\Controller;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use App\Helpers\ApiResponse;

class BookingController extends Controller
{
    public function index()
    {
        try {
            $bookings = Booking::with(['user', 'flight.fromAirport', 'flight.toAirport'])->get()->map(function ($booking) {
                return [
                    'id' => $booking->id,
                    'passenger_name' => $booking->passenger_name,
                    'user_id' => $booking->user->id,
                    'flight' => $booking->flight->id,
                    'status' => $booking->status,
                    'status_updated_by' => $booking->updated_by,
                    'ticket_created_at' => $booking->created_at?->toDateTimeString(),
                ];
            });

            return ApiResponse::success('Daftar booking', $bookings);
        } catch (\Exception $e) {
            return ApiResponse::error('Gagal mendapatkan daftar booking: ' . $e->getMessage());
        }
    }


    public function show($id)
    {
        try {
            $booking = Booking::with(['user', 'flight.fromAirport', 'flight.toAirport'])
                ->findOrFail($id);

            $data = [
                'id' => $booking->id,
                'passenger_name' => $booking->passenger_name,
                'ticket_created_by' => [
                    'id' => $booking->user->id,
                    'name' => $booking->user->name,
                    'email' => $booking->user->email,
                ],
                'flight' => [
                    'flight_id' => $booking->flight->id,
                    'flight_code' => $booking->flight->flight_code,
                    'airline' => $booking->flight->airline,
                    'from_airport_id' => $booking->flight->from_airport_id,
                    'to_airport_id' => $booking->flight->to_airport_id,
                    'departure_date' => $booking->flight->departure_time->format('Y-m-d'),
                    'departure_time' => $booking->flight->departure_time->format('H:i'),
                    'arrival_date' => $booking->flight->arrival_time->format('Y-m-d'),
                    'arrival_time' => $booking->flight->arrival_time->format('H:i'),
                ],
                'seat_number' => $booking->seat_number,
                'status' => $booking->status,
                'status_updated_by' => $booking->updatedByUser ? [
                    'name' => $booking->updatedByUser->name,
                    'email' => $booking->updatedByUser->email,
                ] : null,
                'ticket_created_at' => $booking->created_at?->toDateTimeString(),
            ];

            return ApiResponse::success('Detail booking', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Tidak menemukan data booking tersebut. ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, Booking $booking)
    {
        try {
            $validated = $request->validate([
                'status' => ['required', Rule::in(['pending', 'confirmed', 'cancelled'])],
            ]);

            $booking->status = $validated['status'];
            $booking->updated_by = auth()->id();
            $booking->save();

            return ApiResponse::success('Status booking berhasil diperbarui', [
                'id' => $booking->id,
                'status' => $booking->status,
            ]);
        } catch (ValidationException $e) {
            return ApiResponse::validationError($e->errors(), 'Validasi gagal');
        } catch (\Exception $e) {
            Log::error('Gagal memperbarui status booking: ' . $e->getMessage());

            return ApiResponse::error('Terjadi kesalahan saat memperbarui status booking: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $booking = Booking::findOrFail($id);
            $booking->deleted_by = auth()->id();
            $booking->save();

            $booking->delete();

            return ApiResponse::successNodata('Booking berhasil dihapus');
        } catch (\Exception $e) {
            return ApiResponse::error('Terjadi kesalahan saat menghapus booking: ' . $e->getMessage());
        }
    }

}
