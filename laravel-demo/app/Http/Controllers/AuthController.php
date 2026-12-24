<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;

class AuthController extends Controller
{
    /** POST /api/auth/register */
    public function register(RegisterRequest $request)
    {
        // Password di-hash otomatis oleh cast 'hashed'. Role selalu "user".
        $user = User::create($request->validated());

        return (new UserResource($user))
            ->additional(['message' => 'Registrasi berhasil.'])
            ->response()
            ->setStatusCode(201);
    }

    /** POST /api/auth/login */
    public function login(LoginRequest $request)
    {
        $token = auth('api')->attempt($request->validated());

        if (! $token) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => new UserResource(auth('api')->user()),
            'access_token' => $token,
            'token_type' => 'bearer',
            'expires_in' => auth('api')->factory()->getTTL() * 60,
        ]);
    }

    /** GET /api/auth/me */
    public function me()
    {
        return new UserResource(auth('api')->user());
    }

    /** POST /api/auth/logout */
    public function logout()
    {
        // Token dimasukkan ke blacklist sehingga tidak bisa dipakai lagi
        auth('api')->logout();

        return response()->json(['message' => 'Logout berhasil.']);
    }
}
