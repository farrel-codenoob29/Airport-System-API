<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Flight;
use App\Models\Airport;

class CheckDataOwnership
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        $routeName = $request->route()->getName();
        $routeUri = $request->path();

        $resourceName = null;
        if (Str::contains($routeUri, 'airports')) {
            $resourceName = 'airports';
            $modelClass = Airport::class;
            $paramKey = 'id';
            $requiredRole = 'admin_bandara';
        } elseif (Str::contains($routeUri, 'flights')) {
            $resourceName = 'flights';
            $modelClass = Flight::class;
            $paramKey = 'id';
            $requiredRole = 'admin_penerbangan';
        } else {
            return response()->json([
                'error' => true,
                'message' => 'Akses tidak valid. Resource tidak dikenali.',
            ], 400);
        }

        if (!$user->hasRole($requiredRole)) {
            return response()->json([
                'error' => true,
                'message' => "Akses ditolak. Hanya pengguna dengan peran $requiredRole yang dapat mengakses data ini.",
            ], 403);
        }

        if ($request->isMethod('post')) {
            return $next($request);
        }

        $id = $request->route($paramKey);
        $data = $modelClass::find($id);

        if (!$data) {
            return response()->json([
                'error' => true,
                'message' => "Data $resourceName tidak ditemukan.",
            ], 404);
        }

        if ($data->created_by !== $user->id) {
            return response()->json([
                'error' => true,
                'message' => 'Anda tidak memiliki izin karena bukan Anda yang membuat data ini.',
            ], 403);
        }

        return $next($request);
    }
}
