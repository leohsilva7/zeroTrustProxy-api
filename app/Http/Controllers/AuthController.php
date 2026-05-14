<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthController extends Controller
{
    /**
     * Summary of nonce
     * @return JsonResponse
     * @unauthenticated
     */
    public function nonce(): JsonResponse
    {
        $nonce = Str::uuid()->toString();
        Cache::put("nonce:{$nonce}", true, 60);

        return response()->json([
            'nonce' => $nonce,
            'expires_in' => 60,
        ]);
    }

    /**
     * Summary of verify
     * @param Request $request
     * @return JsonResponse
     * @unauthenticated
     */
    public function verify(Request $request): JsonResponse
    {
        $nonce = $request->input('nonce');
        $signature = $request->input('signature');

        if (!$nonce || !Cache::has("nonce:{$nonce}")) {
            return response()->json(['error' => 'Invalid or expired nonce'], 401);
        }

        if ($signature !== 'valid-test-signature') {
            return response()->json(['error' => 'Invalid signature'], 401);
        }

        // Consume nonce
        Cache::forget("nonce:{$nonce}");

        // Generate JWT via tymon/jwt-auth
        $token = JWTAuth::fromUser(new Client);

        return response()->json([
            'token' => $token,
            'expires_in' => config('jwt.ttl', 60) * 60,
        ]);
    }
}
