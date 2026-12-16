<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Models\Admin;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    private const INVALID_LOGIN_MESSAGE = 'Invalid email or password';

    private const DUMMY_PASSWORD_HASH = '$2y$12$1qTqFowFodxSnM8YTjX0T.GDpt64hCsypmbV62YB8wNbdQONuygIy';

    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $admin = Admin::query()->where('email', $credentials['email'])->first();
        $passwordMatches = Hash::check(
            $credentials['password'],
            $admin?->password_hash ?? self::DUMMY_PASSWORD_HASH
        );

        if (! $admin || ! $passwordMatches) {
            return response()->json([
                'success' => false,
                'message' => self::INVALID_LOGIN_MESSAGE,
            ], 401);
        }

        $token = JWTAuth::fromUser($admin);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'admin' => [
                'id' => (string) $admin->getKey(),
                'email' => $admin->email,
            ],
        ]);
    }
}
