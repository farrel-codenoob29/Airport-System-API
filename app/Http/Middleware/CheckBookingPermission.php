<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Booking;

class CheckBookingPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $parameters = $request->route()->parameters();
        $bookingParam = $parameters['booking'] ?? $parameters['id'] ?? null;

        if ($bookingParam instanceof Booking) {
            $booking = $bookingParam;
        } elseif (is_numeric($bookingParam)) {
            $booking = Booking::find($bookingParam);
        } else {
            return response()->json([
                'error' => true,
                'message' => 'ID booking tidak valid.',
            ], 400);
        }

        if (!$booking) {
            return response()->json([
                'error' => true,
                'message' => 'Data booking tidak ditemukan.',
            ], 404);
        }

        $user = auth()->user();
        $userRole = $user->getRoleNames()->first();

        if (!$user->hasRole('admin_booking')) {
            return response()->json([
                'error' => true,
                'message' => "Role anda $userRole, Akses ditolak. Hanya pengguna dengan role admin_booking yang dapat mengakses data ini.",
            ], 403);
        }

        $routeName = $request->route()->getActionMethod();

        if ($routeName === 'updateStatus') {
            if ($booking->status !== 'pending' && $booking->updated_by !== $user->id) {
                return response()->json([
                    'error' => true,
                    'message' => 'Anda tidak memiliki izin untuk mengubah status booking ini. Status sudah dikonfirmasi oleh admin lain.',
                ], 403);
            }
        }

        // === Delete Booking ===
        if ($routeName === 'destroy') {
            if ($booking->status === 'pending') {
                return response()->json([
                    'error' => true,
                    'message' => 'Status masih pending. Silakan konfirmasi atau batalkan terlebih dahulu sebelum menghapus.',
                ], 400);
            }

            if ($booking->updated_by !== $user->id) {
                return response()->json([
                    'error' => true,
                    'message' => 'Anda tidak memiliki izin untuk menghapus booking ini karena bukan Anda yang terakhir memperbarui status.',
                ], 403);
            }
        }

        return $next($request);
    }



}
