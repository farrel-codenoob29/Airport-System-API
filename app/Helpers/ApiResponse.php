<?php

namespace App\Helpers;

class ApiResponse
{
    public static function success($message, $data = null, $code = 200)
    {
        return response()->json([
            'error' => false,
            'message' => $message,
            'data' => $data,
        ], $code);
    }
    public static function error($message, $code = 500)
    {
        return response()->json([
            'error' => true,
            'message' => $message,
        ], $code);
    }
    public static function successNodata($message, $code = 200)
    {
        return response()->json([
            'error' => false,
            'message' => $message,
        ], $code);
    }

    public static function emptytaken($message, $code = 500)
    {
        return response()->json([
            'message' => $message,
        ], $code);
    }

    public static function validationError($errors, $message = 'Validasi gagal', $code = 422)
    {
        return response()->json([
            'error' => true,
            'message' => $message,
            'data' => $errors,
        ], $code);
    }
}
