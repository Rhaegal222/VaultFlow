<?php

namespace App\Services\AI;

use App\Contracts\AIProviderInterface;
use App\Data\AI\SmartCaptureInputData;
use App\Data\AI\SmartCaptureResultData;
use App\Models\Transaction;
use App\Models\User;
use App\Repositories\SmartCaptureRepository;
use Illuminate\Support\Facades\Log;

/**
 * SmartCapture Service - AI-powered natural language transaction capture.
 */
class SmartCaptureService
{
    protected string $systemPrompt = <<<PROMPT
Sei un assistente finanziario per VaultFlow. Il tuo compito è estrarre dati strutturati dalle descrizioni di transazioni in linguaggio naturale.

ESTRAI i seguenti campi dal testo dell'utente:
- amount: numero decimale positivo (es. 45.00)
- category: una tra [Trasporti, Alimentari, Intrattenimento, Bollette, Salute, Casa, Abbigliamento, Altro]
- payment_method: metodo di pagamento menzionato (es. "Visa", "Mastercard", "Contanti") o null
- date: data in formato ISO (YYYY-MM-DD), usa la data odierna se non specificata
- description: breve descrizione della transazione
- type: "expense" per spese, "income" per entrate
- confidence: numero tra 0 e 1 che indica la tua sicurezza nell'estrazione

REGOLE:
1. Rispondi SOLO con JSON valido, nessun testo aggiuntivo
2. Se non riesci a estrarre un campo, usa null
3. L'importo deve essere sempre positivo
4. Se la transazione sembra un'entrata (stipendio, rimborso, vendita), usa type: "income"

ESEMPIO OUTPUT:
{"amount": 45.00, "category": "Trasporti", "payment_method": "Visa", "date": "2024-01-15", "description": "Rifornimento benzina", "type": "expense", "confidence": 0.95}
PROMPT;

    public function __construct(
        protected AIProviderInterface $aiProvider,
        protected SmartCaptureRepository $repository
    ) {}

    /**
     * Process natural language input and create a transaction.
     */
    public function process(User $user, SmartCaptureInputData $input): array
    {
        // Add current date context to the prompt
        $contextPrompt = $this->systemPrompt . "\n\nData corrente: " . now()->toDateString();

        try {
            // Call AI provider
            $response = $this->aiProvider->chat($contextPrompt, $input->text);

            // Parse JSON response
            $parsed = $this->parseAIResponse($response);

            if (!$parsed) {
                return [
                    'success' => false,
                    'error' => 'Impossibile interpretare la risposta',
                    'raw_response' => $response,
                ];
            }

            // Create DTO from parsed data
            $result = SmartCaptureResultData::fromAIResponse($parsed);

            // Create transaction in database
            $transaction = $this->repository->createTransaction($user, [
                'amount' => $result->amount,
                'category' => $result->category,
                'paymentMethod' => $result->paymentMethod,
                'date' => $result->date,
                'description' => $result->description,
                'type' => $result->type,
            ]);

            Log::info('SmartCapture: Transaction created', [
                'user_id' => $user->id,
                'transaction_id' => $transaction->id,
                'confidence' => $result->confidence,
            ]);

            // Broadcast real-time event via Reverb
            event(new \App\Events\TransactionCreatedEvent(
                $user->id,
                $transaction->toArray(),
                'smart_capture'
            ));

            return [
                'success' => true,
                'transaction' => $transaction,
                'extracted' => $result->toArray(),
                'confidence' => $result->confidence,
            ];
        } catch (\Exception $e) {
            Log::error('SmartCapture: Processing failed', [
                'user_id' => $user->id,
                'input' => $input->text,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Parse AI response and extract JSON.
     */
    protected function parseAIResponse(string $response): ?array
    {
        // Try to find JSON in the response
        $response = trim($response);

        // Remove markdown code blocks if present
        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $response, $matches)) {
            $response = $matches[1];
        }

        // Try to decode JSON
        $decoded = json_decode($response, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        // Try to find JSON object in text
        if (preg_match('/\{[\s\S]*\}/', $response, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return null;
    }
}
