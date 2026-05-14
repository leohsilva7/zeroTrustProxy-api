<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ObfuscationMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $prompt = $request->input('prompt');
        $cpfMap = [];
        $counter = 1;

        if (is_string($prompt)) {
            $obfuscatedPrompt = preg_replace_callback('/\b\d{3}\.\d{3}\.\d{3}-\d{2}\b/', function ($matches) use (&$cpfMap, &$counter) {
                $token = "@TOKEN_CPF_{$counter}@";
                $cpfMap[$token] = $matches[0];
                $counter++;

                return $token;
            }, $prompt);

            if (!empty($cpfMap)) {
                $request->merge(['prompt' => $obfuscatedPrompt]);
            }
        }

        $response = $next($request);

        if (!empty($cpfMap) && $response instanceof JsonResponse) {
            $data = $response->getData(true);
            if (isset($data['reply']) && is_string($data['reply'])) {
                $reply = $data['reply'];
                foreach ($cpfMap as $token => $originalValue) {
                    $reply = str_replace($token, $originalValue, $reply);
                }
                $data['reply'] = $reply;
                $response->setData($data);
            }
        }

        return $response;
    }
}
