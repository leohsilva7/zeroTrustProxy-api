<?php

declare(strict_types=1);

use App\Http\Middleware\ObfuscationMiddleware;
use Illuminate\Support\Facades\Route;

it('obfuscates inbound cpf and deobfuscates outbound response', function () {
    Route::post('/test-obfuscation', function () {
        $prompt = request('prompt');

        // The prompt should be obfuscated at this point
        // The AI responds using the token, e.g., 'The status of @TOKEN_CPF_1@ is active.'
        return response()->json([
            'reply' => "The status of {$prompt} is active.",
        ]);
    })->middleware(ObfuscationMiddleware::class);

    $originalCpf = '123.456.789-00';
    $promptText = "Check the status of CPF $originalCpf.";

    $response = $this->postJson('/test-obfuscation', [
        'prompt' => $promptText,
    ]);

    $response->assertSuccessful();

    $json = $response->json();

    expect($json['reply'])->toContain($originalCpf);
    expect($json['reply'])->not->toContain('@TOKEN_CPF_');
});

it('does not modify prompt without sensitive data', function () {
    Route::post('/test-obfuscation-clean', function () {
        $prompt = request('prompt');

        return response()->json(['reply' => "No sensitive data in: {$prompt}"]);
    })->middleware(ObfuscationMiddleware::class);

    $promptText = 'Check the status of my account.';

    $response = $this->postJson('/test-obfuscation-clean', [
        'prompt' => $promptText,
    ]);

    $response->assertSuccessful();
    $response->assertJson([
        'reply' => "No sensitive data in: $promptText",
    ]);
});
