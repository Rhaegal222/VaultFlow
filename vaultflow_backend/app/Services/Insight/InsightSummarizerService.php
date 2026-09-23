<?php

declare(strict_types=1);

namespace App\Services\Insight;

use App\Contracts\AIProviderInterface;
use Illuminate\Support\Facades\Log;

/**
 * Summarizes a raw feed item into a short, plain-language blurb and tags it
 * with a category, using whichever App\Contracts\AIProviderInterface
 * implementation is bound in the container (see AppServiceProvider — by
 * default Anthropic when ANTHROPIC_API_KEY is set, else OpenAI, else
 * Ollama). Falls back to a naive summary (no categorization) when no
 * provider is available or the call fails, so the fetch command still
 * stores something useful.
 */
class InsightSummarizerService
{
    private const VALID_CATEGORIES = ['NORMATIVA', 'STRATEGIA', 'AGEVOLAZIONE', 'TASSAZIONE', 'ALTRO'];

    public function __construct(
        protected AIProviderInterface $aiProvider
    ) {}

    /**
     * @return array{summary: string, category: string}
     */
    public function summarize(string $title, string $rawContent, string $defaultCategory): array
    {
        if (! $this->aiProvider->isAvailable() || trim($rawContent) === '') {
            return [
                'summary' => $this->naiveSummary($rawContent),
                'category' => $defaultCategory,
            ];
        }

        try {
            $text = $this->aiProvider->chat(
                $this->systemPrompt(),
                $this->buildPrompt($title, $rawContent),
                ['max_tokens' => 300, 'temperature' => 0.1]
            );

            return $this->parseModelResponse($text, $defaultCategory, $rawContent);
        } catch (\Throwable $e) {
            Log::warning("financial-insights: summarizer exception: {$e->getMessage()}");

            return [
                'summary' => $this->naiveSummary($rawContent),
                'category' => $defaultCategory,
            ];
        }
    }

    private function systemPrompt(): string
    {
        return 'You help an Italian personal-finance app surface relevant regulatory and tax news to users. '
            .'Given the title and text of a news item, respond with EXACTLY two lines and nothing else.';
    }

    private function buildPrompt(string $title, string $rawContent): string
    {
        $categories = implode(', ', self::VALID_CATEGORIES);

        return <<<PROMPT
SUMMARY: <one or two plain-language sentences in Italian, explaining what changed and why it might matter for someone's personal finances or taxes. If the item is not relevant to personal finance/tax/savings, say so briefly instead.>
CATEGORY: <one of: {$categories}>

Title: {$title}
Text: {$rawContent}
PROMPT;
    }

    /**
     * @return array{summary: string, category: string}
     */
    private function parseModelResponse(string $text, string $defaultCategory, string $rawContent): array
    {
        $summary = $this->naiveSummary($rawContent);
        $category = $defaultCategory;

        if (preg_match('/SUMMARY:\s*(.+)/i', $text, $m)) {
            $summary = trim($m[1]);
        }

        if (preg_match('/CATEGORY:\s*(\w+)/i', $text, $m)) {
            $candidate = strtoupper(trim($m[1]));
            if (in_array($candidate, self::VALID_CATEGORIES, true)) {
                $category = $candidate;
            }
        }

        return ['summary' => $summary, 'category' => $category];
    }

    private function naiveSummary(string $rawContent): string
    {
        $trimmed = trim($rawContent);

        return $trimmed === ''
            ? ''
            : (mb_strlen($trimmed) > 240 ? mb_substr($trimmed, 0, 237).'...' : $trimmed);
    }
}
