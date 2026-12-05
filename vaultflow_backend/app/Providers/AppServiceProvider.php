<?php

namespace App\Providers;

use App\Contracts\AIProviderInterface;
use App\Contracts\NotificationProviderInterface;
use App\Services\Notifications\FcmHttpProvider;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(NotificationProviderInterface::class, FcmHttpProvider::class);
        $this->app->bind(\App\Contracts\Reconciliation\FinancialPostingPort::class, \App\Services\Accounting\ReconciledLedgerPostingService::class);

        $this->app->tag([
            \App\Services\Documents\BancoPostaStatementParser::class,
            \App\Services\Documents\TradeRepublicStatementParser::class,
            \App\Services\Documents\PayslipDocumentParser::class,
            \App\Services\Documents\MedicalCertificateParser::class,
        ], 'documents.parsers');
        foreach ([
            \App\Enums\FinancialDocumentType::EmploymentContract,
            \App\Enums\FinancialDocumentType::TaxCertificate,
            \App\Enums\FinancialDocumentType::TaxDocument,
            \App\Enums\FinancialDocumentType::LoanDocument,
        ] as $type) {
            $binding = 'documents.parser.'.$type->value;
            $this->app->bind($binding, static fn () => new \App\Services\Documents\LabelledFinancialDocumentParser($type));
            $this->app->tag([$binding], 'documents.parsers');
        }
        $this->app->bind(\App\Services\Documents\DocumentParserRegistry::class,
            static fn ($app) => new \App\Services\Documents\DocumentParserRegistry($app->tagged('documents.parsers')));

        // AI Provider: Anthropic when configured, else OpenAI in production, Ollama locally
        $this->app->bind(AIProviderInterface::class, function ($app) {
            if (config('services.anthropic.api_key')) {
                return new AnthropicProvider();
            }
            if (config('services.openai.api_key')) {
                return new OpenAIProvider();
            }
            return new OllamaProvider();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
