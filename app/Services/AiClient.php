<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class AiClient
{
    public function ask(string $prompt, int $maxTokens = 600): string
    {
        $key = config('services.ai.key');

        if (! $key) {
            throw new RuntimeException('AI_API_KEY is not configured.');
        }

        $response = Http::withHeaders([
            'x-api-key' => $key,
            'anthropic-version' => '2023-06-01',
        ])->timeout(60)->post(config('services.ai.url'), [
            'model' => config('services.ai.model'),
            'max_tokens' => $maxTokens,
            'messages' => [['role' => 'user', 'content' => $prompt]],
        ]);

        if ($response->failed()) {
            throw new RuntimeException('AI request failed: '.$response->status());
        }

        return trim((string) $response->json('content.0.text'));
    }
}