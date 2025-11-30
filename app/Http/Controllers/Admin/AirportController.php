<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\Request;
use App\Models\Airport;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class AirportController extends Controller
{
    public function index()
    {
        try {
            $airports = Airport::all();
            return ApiResponse::success('Daftar bandara berhasil diambil', $airports);
        } catch (\Exception $e) {
            return ApiResponse::error('Gagal mengambil daftar bandara: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        try {
            $airport = Airport::with([
                'createdByUser:id,name,email',
                'updatedByUser:id,name,email',
                'deletedByUser:id,name,email'
            ])->findOrFail($id);

            $data = [
                'id' => $airport->id,
                'code' => $airport->code,
                'name' => $airport->name,
                'city' => $airport->city,
                'country' => $airport->country,
                'created_by' => $airport->createdByUser ? [
                    'name' => $airport->createdByUser->name,
                    'email' => $airport->createdByUser->email,
                    'role' => $airport->createdByUser->getRoleNames()->first() ?? null,
                ] : null,
                'updated_by' => $airport->updatedByUser ? [
                    'name' => $airport->updatedByUser->name,
                    'email' => $airport->updatedByUser->email,
                    'role' => $airport->updatedByUser->getRoleNames()->first() ?? null,
                ] : null,
                'deleted_by' => $airport->deletedByUser ? [
                    'name' => $airport->deletedByUser->name,
                    'email' => $airport->deletedByUser->email,
                    'role' => $airport->deletedByUser->getRoleNames()->first() ?? null,
                ] : null,
                'created_at' => $airport->created_at,
                'updated_at' => $airport->updated_at,
                'deleted_at' => $airport->deleted_at,
            ];

            return ApiResponse::success('Berhasil mengambil detail bandara', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Tidak menemukan data bandara tersebut. ' . $e->getMessage());
        }
    }

    public function store(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'code' => 'required|unique:airports,code|size:3|alpha',
                'name' => 'required|string|max:255',
                'city' => 'required|string|max:255',
                'country' => 'required|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validasi gagal',
                    'data' => $validator->errors()
                ], 422);
            }

            $airport = new Airport();
            $airport->code = strtoupper($request->code);
            $airport->name = $request->name;
            $airport->city = $request->city;
            $airport->country = $request->country;
            $airport->created_by = auth()->id();
            $airport->save();

            return ApiResponse::success('Airport berhasil dibuat', $airport);
        } catch (\Exception $e) {
            return ApiResponse::error('Terjadi kesalahan saat menyimpan airport: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $airport = Airport::findOrFail($id);
            $validator = Validator::make($request->all(), [
                'code' => 'sometimes|required|size:3|alpha|unique:airports,code,' . $id,
                'name' => 'sometimes|required|string|max:255',
                'city' => 'sometimes|required|string|max:255',
                'country' => 'sometimes|required|string|max:255',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'error' => true,
                    'message' => 'Validation failed',
                    'data' => $validator->errors()
                ], 422);
            }

            if ($request->has('code'))
                $airport->code = strtoupper($request->code);
            if ($request->has('name'))
                $airport->name = $request->name;
            if ($request->has('city'))
                $airport->city = $request->city;
            if ($request->has('country'))
                $airport->country = $request->country;

            $airport->updated_by = auth()->id();
            $airport->save();

            return ApiResponse::success('Airport berhasil diperbarui', $airport);
        } catch (\Exception $e) {
            return ApiResponse::error('Terjadi kesalahan saat memperbarui airport: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            $airport = Airport::findOrFail($id);
            $airport->deleted_by = auth()->id();
            $airport->save();

            $airport->delete();

            return ApiResponse::successNodata('Airport berhasil dihapus');
        } catch (\Exception $e) {
            return ApiResponse::error('Terjadi kesalahan saat menghapus airport: ' . $e->getMessage());
        }
    }
}
