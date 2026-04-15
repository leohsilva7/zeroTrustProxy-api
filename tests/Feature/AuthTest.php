<?php

declare(strict_types=1);

use App\Http\Middleware\JwtAuthMiddleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

it('generates a nonce', function () {
    $response = $this->getJson('/api/v1/auth/nonce');
    $response->assertSuccessful();
    $response->assertJsonStructure(['nonce', 'expires_in']);

    // Nonce should be cached
    $nonce = $response->json('nonce');
    expect(Cache::has("nonce:{$nonce}"))->toBeTrue();
});

it('verifies signature and returns token', function () {
    $nonce = 'test-nonce-123';
    Cache::put("nonce:{$nonce}", true, 60);

    $response = $this->postJson('/api/v1/auth/verify', [
        'nonce' => $nonce,
        'signature' => 'valid-test-signature', // Hardcoded valid signature for MVP
    ]);

    $response->assertSuccessful();
    $response->assertJsonStructure(['token', 'expires_in']);

    // Nonce should be consumed/deleted
    expect(Cache::has("nonce:{$nonce}"))->toBeFalse();
});

it('rejects invalid signature', function () {
    $nonce = 'test-nonce-123';
    Cache::put("nonce:{$nonce}", true, 60);

    $response = $this->postJson('/api/v1/auth/verify', [
        'nonce' => $nonce,
        'signature' => 'invalid-signature',
    ]);

    $response->assertStatus(401);
});

it('rejects invalid or expired nonce', function () {
    $response = $this->postJson('/api/v1/auth/verify', [
        'nonce' => 'non-existent-nonce',
        'signature' => 'valid-test-signature',
    ]);

    $response->assertStatus(401);
});

it('protects routes with jwt auth middleware', function () {
    Route::get('/test-jwt', function () {
        return response()->json(['message' => 'success']);
    })->middleware(JwtAuthMiddleware::class);

    // No token
    $this->getJson('/test-jwt')->assertStatus(401);

    // Get a real token from the verify endpoint
    $nonce = 'test-nonce-jwt';
    Cache::put("nonce:{$nonce}", true, 60);
    $authResponse = $this->postJson('/api/v1/auth/verify', [
        'nonce' => $nonce,
        'signature' => 'valid-test-signature',
    ]);

    $token = $authResponse->json('token');

    // With token
    $this->getJson('/test-jwt', [
        'Authorization' => "Bearer {$token}",
    ])->assertSuccessful()
        ->assertJson(['message' => 'success']);
});
