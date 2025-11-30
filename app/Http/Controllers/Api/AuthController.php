<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                'email' => 'required|string|email|max:255|unique:users',
                'password' => 'required|string|min:6|confirmed',
            ]);

            if ($validator->fails()) {
                return ApiResponse::validationError($validator->errors());
            }

            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
            ]);

            $user->assignRole('user');

                $data = [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'role' => $user->getRoleNames()->first()
                    ]
                    ];
            return ApiResponse::success('Registrasi berhasil', $data);
        } catch (\Exception $e) {
            return ApiResponse::error('Terjadi kesalahan saat registrasi: ' . $e->getMessage());
        }
    }

    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required'
            ]);

            if (!Auth::attempt($request->only('email', 'password'))) {
                return ApiResponse::error('Email atau password salah');
            }

            $user = Auth::user();

                $data = [
                    'token' => $user->createToken('API Token')->plainTextToken
                ];
                return ApiResponse::success('Login berhasil', $data);
        } catch (ValidationException $e) {
            return ApiResponse::validationError($e->errors(), 'Validasi gagal');
        } catch (\Exception $e) {
            // Tangkap error umum lainnya
            return ApiResponse::error('Terjadi kesalahan saat login: ' . $e->getMessage());
        }
    }

    public function logout(Request $request)
    {
        try {
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'message' => 'Tidak dapat logout, user tidak ditemukan'
                ], 401);
            }

            $user->currentAccessToken()->delete();

            return ApiResponse::successNodata('Logout berhasil');
        } catch (\Exception $e) {
            return ApiResponse::error('Terjadi kesalahan saat logout: ' . $e->getMessage());
        }
    }

    public function me(Request $request)
    {
        $user = $request->user();

            $_POSTdata = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first()
            ];
        return ApiResponse::success('Berhasil mengambil data user', $_POSTdata);
    }
}
