<?php

declare(strict_types=1);

use App\Ai\Agents\ProxyAgent;
use App\Models\Client;
use Tymon\JWTAuth\Facades\JWTAuth;

it('requires authentication to ask the AI', function () {
    $response = $this->postJson('/api/v1/ask', [
        'prompt' => 'Hello',
    ]);

    $response->assertStatus(401);
});

it('obfuscates the prompt, queries the AI, and deobfuscates the response', function () {
    $token = JWTAuth::fromUser(new Client);

    // Fake the agent response
    // The Agent receives the obfuscated prompt, so it should reply about the token
    ProxyAgent::fake(['The status of CPF @TOKEN_CPF_1@ is clear.']);

    $originalCpf = '999.888.777-66';
    $originalPrompt = "What is the status of CPF $originalCpf?";

    $response = $this->postJson('/api/v1/ask', [
        'prompt' => $originalPrompt,
    ], [
        'Authorization' => "Bearer {$token}",
    ]);

    $response->assertSuccessful();

    // Assert the agent was prompted with the obfuscated string
    ProxyAgent::assertPrompted('What is the status of CPF @TOKEN_CPF_1@?');

    // Asset the final JSON response is deobfuscated
    $json = $response->json();
    expect($json['reply'])->toContain($originalCpf);
    expect($json['reply'])->not->toContain('@TOKEN_CPF_');

    // Check if the reply actually says it's clear
    expect($json['reply'])->toBe("The status of CPF $originalCpf is clear.");
});
