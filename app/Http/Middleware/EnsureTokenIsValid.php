<?php

namespace App\Http\Middleware;

use App\Models\Admin;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Tymon\JWTAuth\Exceptions\JWTException;
use Tymon\JWTAuth\Exceptions\TokenExpiredException;
use Tymon\JWTAuth\Facades\JWTAuth;

class EnsureTokenIsValid
{
    public function handle(Request $request, Closure $next): Response
    {
        try {
            $payload = JWTAuth::parseToken()->getPayload();
        } catch (TokenExpiredException) {
            return $this->unauthorized('Token has expired');
        } catch (JWTException) {
            return $this->unauthorized('Unauthenticated');
        }

        if (config('jwt.lock_subject') && ! JWTAuth::checkSubjectModel(Admin::class)) {
            return $this->unauthorized('Unauthenticated');
        }

        $admin = Admin::query()->find($payload->get('sub'));

        if (! $admin) {
            return $this->unauthorized('Unauthenticated');
        }

        Auth::guard('admin')->setUser($admin);
        $request->attributes->set('admin', $admin);

        return $next($request);
    }

    private function unauthorized(string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 401);
    }
}
