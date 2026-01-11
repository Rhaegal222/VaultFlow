<?php

namespace App\Providers;

use App\Contracts\AIProviderInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Ollama AI Provider for local LLM inference.
 */
class OllamaProvider implements AIProviderInterface
{
    protected string $baseUrl;
    protected string $model;

    public function __construct()
    {
        $this->baseUrl = config('services.ollama.url', 'http://ollama:11434');
        $this->model = config('services.ollama.model', 'llama3.2');
    }

    public function chat(string $systemPrompt, string $userMessage, array $options = []): string
    {
        $model = $options['model'] ?? $this->model;

        try {
            $response = Http::timeout(120)
                ->post("{$this->baseUrl}/api/chat", [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemPrompt],
                        ['role' => 'user', 'content' => $userMessage],
                    ],
                    'stream' => false,
                    'options' => [
                        'temperature' => $options['temperature'] ?? 0.1,
                    ],
                ]);

            if ($response->failed()) {
                Log::error('Ollama API error', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);
                throw new \Exception('Ollama API request failed: ' . $response->body());
            }

            $data = $response->json();
            return $data['message']['content'] ?? '';
        } catch (\Exception $e) {
            Log::error('Ollama provider error', ['error' => $e->getMessage()]);
            throw $e;
        }
    }

    public function isAvailable(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/api/tags");
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }
}
