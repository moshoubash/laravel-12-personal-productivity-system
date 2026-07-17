<?php

namespace App\Services;

use App\Models\UserSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenRouterService
{
    public const BASE_URL = 'https://openrouter.ai/api/v1';

    public const MODELS = [
        'openai/gpt-4o-mini' => 'GPT-4o mini',
        'openai/gpt-4o' => 'GPT-4o',
        'anthropic/claude-3.5-sonnet' => 'Claude 3.5 Sonnet',
        'anthropic/claude-3-haiku' => 'Claude 3 Haiku',
        'meta-llama/llama-3.1-8b-instruct' => 'Llama 3.1 8B',
        'meta-llama/llama-3.1-70b-instruct' => 'Llama 3.1 70B',
        'mistralai/mistral-7b-instruct' => 'Mistral 7B',
        'mistralai/mixtral-8x7b-instruct' => 'Mixtral 8x7B',
        'google/gemini-flash-1.5' => 'Gemini Flash',
        'tencent/hy3:free' => 'Tencent: Hy3 (free)',
        'cohere/north-mini-code:free' => 'Cohere: North Mini Code (free)',
    ];

    protected function apiKey(): ?string
    {
        $setting = UserSetting::where('user_id', auth()->id())->first();
        if (!$setting || !$setting->openrouter_api_key) {
            return null;
        }

        return $setting->openrouter_api_key;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey() !== null;
    }

    /**
     * Non-streaming completion (fallback / single shot).
     */
    public function complete(string $model, array $messages, float $temperature = 0.7): ?string
    {
        $key = $this->apiKey();
        if (!$key) {
            return null;
        }

        $response = Http::withToken($key)
            ->timeout(120)
            ->post(self::BASE_URL.'/chat/completions', [
                'model' => $model,
                'messages' => $messages,
                'temperature' => $temperature,
                'stream' => false,
            ]);

        if (!$response->successful()) {
            Log::warning('OpenRouter request failed', ['status' => $response->status(), 'body' => $response->body()]);

            return null;
        }

        return $response->json('choices.0.message.content');
    }

    /**
     * Streaming completion using a generator of text chunks.
     */
    public function stream(string $model, array $messages, float $temperature = 0.7): \Generator
    {
        $key = $this->apiKey();
        if (!$key) {
            return;
        }

        $response = Http::withToken($key)
            ->timeout(180)
            ->withOptions(['stream' => true])
            ->post(self::BASE_URL.'/chat/completions', [
                'model' => $model,
                'messages' => $messages,
                'temperature' => $temperature,
                'stream' => true,
            ]);

        if (!$response->successful()) {
            Log::warning('OpenRouter stream failed', ['status' => $response->status(), 'body' => $response->body()]);
            yield "\n[Error: the model request failed. Check your API key and model availability.]";

            return;
        }

        $stream = $response->toPsrResponse()->getBody();
        $buffer = '';
        while (!$stream->eof()) {
            $chunk = $stream->read(1024);
            if ($chunk === '') {
                continue;
            }
            $buffer .= $chunk;
            while (($pos = strpos($buffer, "\n")) !== false) {
                $line = trim(substr($buffer, 0, $pos));
                $buffer = substr($buffer, $pos + 1);
                if (!str_starts_with($line, 'data:')) {
                    continue;
                }
                $payload = trim(substr($line, 5));
                if ($payload === '[DONE]') {
                    break 2;
                }
                $data = json_decode($payload, true);
                if (!isset($data['choices'][0]['delta']['content'])) {
                    continue;
                }
                yield $data['choices'][0]['delta']['content'];
            }
        }
    }
}
