<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\Flight;
use App\Models\Airport;
use Carbon\Carbon;
use App\Helpers\ApiResponse;


use App\Http\Controllers\Controller;

class FlightController extends Controller
{
    public function index()
    {
        try {
            $flights = Flight::with(['fromAirport', 'toAirport'])->get();

            $data = $flights->map(function ($flight) {
                return [
                    'id' => $flight->id,
                    'airline' => $flight->airline,
                    'flight_code' => $flight->flight_code,
                    'departure_date' => Carbon::parse($flight->departure_time)->format('d F Y'),
                    'departure_time' => Carbon::parse($flight->departure_time)->format('H:i'),
                    'arrival_date' => Carbon::parse($flight->arrival_time)->format('d F Y'),
                    'arrival_time' => Carbon::parse($flight->arrival_time)->format('H:i'),
                    'capacity' => $flight->capacity,
                    'from_airport' => $flight->from_airport_id,
                    'to_airport' => $flight->to_airport_id,
                    'created_by' => $flight->created_by,
                    'updated_by' => $flight->updated_by,
                    'deleted_by' => $flight->deleted_by,
                    'created_at' => $flight->created_at,
                    'updated_at' => $flight->updated_at,
                    'deleted_at' => $flight->deleted_at,
                ];
            });

            return ApiResponse::success('Berhasil mengambil daftar penerbangan', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Gagal mengambil daftar penerbangan: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $flight = Flight::with([
                'fromAirport',
                'toAirport',
                'createdByUser:id,name,email',
                'updatedByUser:id,name,email',
                'deletedByUser:id,name,email'
            ])->findOrFail($id);

            $data = [
                'id' => $flight->id,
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
                'created_by' => $flight->createdByUser ? [
                    'name' => $flight->createdByUser->name,
                    'email' => $flight->createdByUser->email,
                    'role' => $flight->createdByUser->getRoleNames()->first() ?? null,
                ] : null,
                'updated_by' => $flight->updatedByUser ? [
                    'name' => $flight->updatedByUser->name,
                    'email' => $flight->updatedByUser->email,
                    'role' => $flight->updatedByUser->getRoleNames()->first() ?? null,
                ] : null,
                'deleted_by' => $flight->deletedByUser ? [
                    'name' => $flight->deletedByUser->name,
                    'email' => $flight->deletedByUser->email,
                    'role' => $flight->deletedByUser->getRoleNames()->first() ?? null,
                ] : null,
                'created_at' => $flight->created_at,
                'updated_at' => $flight->updated_at,
                'deleted_at' => $flight->deleted_at,
            ];
            return ApiResponse::success('Berhasil mengambil detail penerbangan', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Tidak menemukan data penerbangan tersebut. ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $request->validate([
                'flight_code' => 'required|string|size:5|unique:flights,flight_code',
                'airline' => 'required|string|max:255',
                'from_airport_id' => 'required|exists:airports,id|different:to_airport_id',
                'to_airport_id' => 'required|exists:airports,id',
                'departure_date' => 'required|date_format:d F Y',
                'departure_time' => 'required|date_format:H:i',
                'arrival_date' => 'required|date_format:d F Y',
                'arrival_time' => 'required|date_format:H:i',
                'capacity' => 'required|integer|min:1',
            ]);

            $departure = Carbon::createFromFormat('d F Y H:i', $request->departure_date . ' ' . $request->departure_time);
            $arrival = Carbon::createFromFormat('d F Y H:i', $request->arrival_date . ' ' . $request->arrival_time);

            if ($arrival <= $departure) {
                return response()->json([
                    'error' => true,
                    'message' => 'Waktu kedatangan harus setelah waktu keberangkatan.'
                ], 422);
            }

            $flight = Flight::create([
                'flight_code' => $request->flight_code,
                'airline' => $request->airline,
                'from_airport_id' => $request->from_airport_id,
                'to_airport_id' => $request->to_airport_id,
                'departure_time' => $departure,
                'arrival_time' => $arrival,
                'capacity' => $request->capacity,
                'created_by' => auth()->id(),
            ]);

            $flight->load(['createdByUser', 'updatedByUser', 'deletedByUser']);

            $data = [
                'id' => $flight->id,
                'flight_code' => $flight->flight_code,
                'airline' => $flight->airline,
                'from_airport_id' => $flight->from_airport_id,
                'to_airport_id' => $flight->to_airport_id,
                'departure_time' => $flight->departure_time,
                'arrival_time' => $flight->arrival_time,
                'capacity' => $flight->capacity,
                'created_by' => $flight->createdByUser,
                'updated_by' => $flight->updatedByUser,
                'deleted_by' => $flight->deletedByUser,
                'created_at' => $flight->created_at,
                'updated_at' => $flight->updated_at,
                'deleted_at' => $flight->deleted_at,
            ];

            return ApiResponse::success('Penerbangan berhasil ditambahkan.', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Gagal menambahkan penerbangan: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $request->validate([
                'flight_code' => 'required|string|size:5|unique:flights,flight_code,' . $id,
                'airline' => 'required|string|max:255',
                'from_airport_id' => 'required|exists:airports,id|different:to_airport_id',
                'to_airport_id' => 'required|exists:airports,id',
                'departure_date' => 'required|date_format:d F Y',
                'departure_time' => 'required|date_format:H:i',
                'arrival_date' => 'required|date_format:d F Y',
                'arrival_time' => 'required|date_format:H:i',
                'capacity' => 'required|integer|min:1',
            ]);

            $flight = Flight::findOrFail($id);

            $departure = Carbon::createFromFormat('d F Y H:i', $request->departure_date . ' ' . $request->departure_time);
            $arrival = Carbon::createFromFormat('d F Y H:i', $request->arrival_date . ' ' . $request->arrival_time);

            if ($arrival <= $departure) {
                return response()->json([
                    'error' => true,
                    'message' => 'Waktu kedatangan harus setelah waktu keberangkatan.'
                ], 422);
            }

            $flight->update([
                'flight_code' => $request->flight_code,
                'airline' => $request->airline,
                'from_airport_id' => $request->from_airport_id,
                'to_airport_id' => $request->to_airport_id,
                'departure_time' => $departure,
                'arrival_time' => $arrival,
                'capacity' => $request->capacity,
                'updated_by' => auth()->id(),
            ]);

            $flight->load(['createdByUser', 'updatedByUser', 'deletedByUser']);

            $data = [
                'id' => $flight->id,
                'flight_code' => $flight->flight_code,
                'airline' => $flight->airline,
                'from_airport_id' => $flight->from_airport_id,
                'to_airport_id' => $flight->to_airport_id,
                'departure_time' => $flight->departure_time,
                'arrival_time' => $flight->arrival_time,
                'capacity' => $flight->capacity,
                'created_by' => $flight->createdByUser,
                'updated_by' => $flight->updatedByUser,
                'deleted_by' => $flight->deletedByUser,
                'created_at' => $flight->created_at,
                'updated_at' => $flight->updated_at,
                'deleted_at' => $flight->deleted_at,
            ];

            return ApiResponse::success('Penerbangan berhasil diperbarui.', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Gagal memperbarui penerbangan: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $flight = Flight::findOrFail($id);

            $flight->deleted_by = auth()->id();
            $flight->save();

            $flight->delete();

            return ApiResponse::successNodata('Penerbangan berhasil dihapus');
        } catch (\Exception $e) {
            return ApiResponse::error('Terjadi kesalahan saat menghapus penerbangan: ' . $e->getMessage());
        }
    }

}
