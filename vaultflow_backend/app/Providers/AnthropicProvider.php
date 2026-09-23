<?php

namespace App\Providers;

use App\Contracts\AIProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Anthropic (Claude) Provider, using the Messages API.
 *
 * Ported from the local-backend-wip session's InsightSummarizerService,
 * which called the Anthropic API directly — extracted here so it plugs
 * into the same AIProviderInterface abstraction as OpenAIProvider and
 * OllamaProvider and can be reused by any AI-backed feature, not just
 * financial insight summarization.
 */
class AnthropicProvider implements AIProviderInterface
{
    protected string $apiKey;
    protected string $model;
    protected string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.anthropic.api_key', '');
        $this->model = config('services.anthropic.model', 'claude-haiku-4-5-20251001');
        $this->baseUrl = config('services.anthropic.url', 'https://api.anthropic.com/v1');
    }

    public function chat(string $systemPrompt, string $userMessage, array $options = []): string
    {
        if (empty($this->apiKey)) {
            throw new \Exception('Anthropic API key not configured');
        }

        $model = $options['model'] ?? $this->model;

        try {
            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
                'anthropic-version' => '2023-06-01',
                'content-type' => 'application/json',
            ])->timeout(60)->post("{$this->baseUrl}/messages", [
                'model' => $model,
                'max_tokens' => $options['max_tokens'] ?? 500,
                'system' => $systemPrompt,
                'messages' => [
                    ['role' => 'user', 'content' => $userMessage],
                ],
            ]);

            if ($response->failed()) {
                Log::error('Anthropic API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new \Exception('Anthropic API request failed: '.$response->body());
            }

            $data = $response->json();

            return $data['content'][0]['text'] ?? '';
        } catch (\Exception $e) {
            Log::error('Anthropic provider error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function isAvailable(): bool
    {
        return ! empty($this->apiKey);
    }
}
