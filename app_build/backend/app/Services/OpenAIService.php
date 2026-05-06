<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAIService
{
    protected string $apiKey;
    protected string $baseUrl;
    protected string $model;
    protected int $timeout;

    public function __construct()
    {
        $this->apiKey = (string) config('ai.openai.api_key');
        $this->baseUrl = rtrim((string) config('ai.openai.base_url', 'https://api.openai.com/v1'), '/');
        $this->model = (string) config('ai.openai.model', 'gpt-4.1-mini');
        $this->timeout = (int) config('ai.openai.timeout', 180);
    }

    public function chat(array $messages): array
    {
        $response = Http::timeout($this->timeout)
            ->withToken($this->apiKey)
            ->acceptJson()
            ->post("{$this->baseUrl}/chat/completions", [
                'model' => $this->model,
                'messages' => $messages,
                'temperature' => 0.3,
            ]);

        if (!$response->successful()) {
            $body = $response->json();
            $message = data_get($body, 'error.message', $response->body());

            Log::error('OpenAI chat failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new \RuntimeException("OpenAI error: {$message}");
        }

        return $response->json();
    }

    public function prompt(string $userPrompt, ?string $systemPrompt = null): string
    {
        $messages = [];

        if ($systemPrompt) {
            $messages[] = [
                'role' => 'system',
                'content' => $systemPrompt,
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $userPrompt,
        ];

        $json = $this->chat($messages);

        return data_get($json, 'choices.0.message.content', '');
    }

    public function promptForJson(string $userPrompt, ?string $systemPrompt = null, ?int $tripId = null, ?string $feature = null): array
    {
        try {
            $messages = [];
            if ($systemPrompt) {
                $messages[] = ['role' => 'system', 'content' => $systemPrompt];
            }
            $messages[] = ['role' => 'user', 'content' => $userPrompt];

            $jsonResponse = $this->chat($messages);
            $raw = data_get($jsonResponse, 'choices.0.message.content', '');
            $tokenCount = data_get($jsonResponse, 'usage.total_tokens', 0);

            // Strip optional markdown code fences
            $cleaned = preg_replace('/^```(?:json)?\s*/i', '', trim($raw));
            $cleaned = preg_replace('/\s*```$/', '', trim($cleaned));

            $decoded = json_decode(trim($cleaned), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \RuntimeException('AI returned invalid JSON');
            }

            // Log Success
            if ($tripId && $feature) {
                \App\Models\AiGenerationLog::create([
                    'trip_id' => $tripId,
                    'feature' => $feature,
                    'model' => $this->model,
                    'prompt_hash' => md5($userPrompt),
                    'token_count' => $tokenCount,
                    'status' => 'success',
                    'created_by_user_id' => \Illuminate\Support\Facades\Auth::id() ?? 1,
                ]);
            }

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            // Log Failure
            if ($tripId && $feature) {
                \App\Models\AiGenerationLog::create([
                    'trip_id' => $tripId,
                    'feature' => $feature,
                    'model' => $this->model,
                    'prompt_hash' => md5($userPrompt),
                    'error_message' => $e->getMessage(),
                    'status' => 'failure',
                    'created_by_user_id' => \Illuminate\Support\Facades\Auth::id() ?? 1,
                ]);
            }
            throw $e;
        }
    }

    public function promptVisionForJson(string $userPrompt, string $systemPrompt, string $base64Image, ?int $tripId = null, ?string $feature = null): array
    {
        try {
            $messages = [
                [
                    'role' => 'system',
                    'content' => $systemPrompt . "\nReturn ONLY valid JSON. No markdown fences."
                ],
                [
                    'role' => 'user',
                    'content' => [
                        ['type' => 'text', 'text' => $userPrompt],
                        ['type' => 'image_url', 'image_url' => ['url' => 'data:image/jpeg;base64,' . $base64Image]]
                    ]
                ]
            ];

            $response = Http::timeout($this->timeout)
                ->withToken($this->apiKey)
                ->acceptJson()
                ->post("{$this->baseUrl}/chat/completions", [
                    'model' => 'gpt-4o-mini',
                    'messages' => $messages,
                    'temperature' => 0.1,
                ]);

            if (!$response->successful()) {
                throw new \RuntimeException("OpenAI Vision error: " . $response->body());
            }

            $jsonResponse = $response->json();
            $content = data_get($jsonResponse, 'choices.0.message.content', '{}');
            $tokenCount = data_get($jsonResponse, 'usage.total_tokens', 0);

            $cleaned = preg_replace('/^```(?:json)?\s*/i', '', trim($content));
            $cleaned = preg_replace('/\s*```$/', '', trim($cleaned));
            $decoded = json_decode(trim($cleaned), true) ?? [];

            // Log Success
            if ($tripId && $feature) {
                \App\Models\AiGenerationLog::create([
                    'trip_id' => $tripId,
                    'feature' => $feature,
                    'model' => 'gpt-4o-mini',
                    'prompt_hash' => md5($userPrompt),
                    'token_count' => $tokenCount,
                    'status' => 'success',
                    'created_by_user_id' => \Illuminate\Support\Facades\Auth::id() ?? 1,
                ]);
            }

            return $decoded;
        } catch (\Throwable $e) {
             // Log Failure
             if ($tripId && $feature) {
                \App\Models\AiGenerationLog::create([
                    'trip_id' => $tripId,
                    'feature' => $feature,
                    'model' => 'gpt-4o-mini',
                    'prompt_hash' => md5($userPrompt),
                    'error_message' => $e->getMessage(),
                    'status' => 'failure',
                    'created_by_user_id' => \Illuminate\Support\Facades\Auth::id() ?? 1,
                ]);
            }
            throw $e;
        }
    }
}