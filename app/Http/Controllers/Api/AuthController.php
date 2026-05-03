<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    // A1: Register
    public function register(Request $request)
    {
        // Validasi sesuai module
        $validator = validator($request->all(), [
            'full_name' => 'required|string',
            'username'  => [
                'required',
                'min:3',
                'unique:users,username',
                'regex:/^[a-zA-Z0-9._]+$/',
            ],
            'password'  => 'required|min:6',
        ]);

        // Jika validasi gagal → response A1b
        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid field(s) in request',
                'errors'  => $validator->errors(),
            ], 400);
        }

        // Buat user baru
        $user = User::create([
            'full_name' => $request->full_name,
            'username'  => $request->username,
            'password'  => Hash::make($request->password),
            'role'      => 'user', // default role
        ]);

        // Generate token Sanctum
        $token = $user->createToken('auth_token')->plainTextToken;

        // Response A1a
        return response()->json([
            'status'  => 'success',
            'message' => 'User registration successful',
            'data'    => [
                'full_name'  => $user->full_name,
                'username'   => $user->username,
                'updated_at' => $user->updated_at,
                'created_at' => $user->created_at,
                'id'         => $user->id,
                'token'      => $token,
                'role'       => $user->role,
            ],
        ], 201);
    }

    // A2: Login
    public function login(Request $request)
    {
        // Validasi field
        $validator = validator($request->all(), [
            'username' => 'required',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid field(s) in request',
                'errors'  => $validator->errors(),
            ], 400);
        }

        // Cari user berdasarkan username
        $user = User::where('username', $request->username)->first();

        // Cek password → response A2b jika salah
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => 'authentication_failed',
                'message' => 'The username or password you entered is incorrect',
            ], 400);
        }

        // Generate token baru
        $token = $user->createToken('auth_token')->plainTextToken;

        // Response A2a
        return response()->json([
            'status'  => 'success',
            'message' => 'Login successful',
            'data'    => [
                'id'         => $user->id,
                'username'   => $user->username,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                'token'      => $token,
                'role'       => $user->role,
            ],
        ], 200);
    }

    // A3: Logout
    public function logout(Request $request)
    {
        // Hanya hapus token device saat ini (bukan semua token)
        $request->user()->currentAccessToken()->delete();

        // Response A3a
        return response()->json([
            'status'  => 'success',
            'message' => 'Logout successful',
        ], 200);
    }
}