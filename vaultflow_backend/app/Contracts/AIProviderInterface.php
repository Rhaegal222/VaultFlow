<?php

namespace App\Contracts;

/**
 * Interface for AI/LLM providers.
 * Abstracts communication with different language model backends.
 */
interface AIProviderInterface
{
    /**
     * Send a chat completion request to the AI provider.
     *
     * @param string $systemPrompt The system instructions for the AI
     * @param string $userMessage The user's input message
     * @param array $options Additional options (model, temperature, etc.)
     * @return string The AI's response text
     * @throws \Exception If the API call fails
     */
    public function chat(string $systemPrompt, string $userMessage, array $options = []): string;

    /**
     * Check if the provider is available and configured.
     */
    public function isAvailable(): bool;
}
