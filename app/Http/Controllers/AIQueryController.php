<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Ai\Agents\ProxyAgent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AIQueryController extends Controller
{
    public function ask(Request $request): JsonResponse
    {
        $prompt = $request->input('prompt');

        $agent = new ProxyAgent;
        $response = $agent->prompt($prompt);

        return response()->json([
            'reply' => $response->text,
        ]);
    }
}
