<?php

declare(strict_types=1);

namespace App\Services\Payslips;

use App\Contracts\AIProviderInterface;
use App\Contracts\Payslip\PayslipInterface;
use App\Models\Payslip;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Extracts structured payslip data (gross/net/hours/contributions) from the
 * plain text of an uploaded payslip PDF, using the same AIProviderInterface
 * abstraction SmartCaptureService uses for natural-language transactions,
 * then persists the result as a Payslip row.
 *
 * NOTE: this service takes already-extracted PDF text. Turning an actual
 * uploaded PDF file into text is the controller's job; see the "PDF text
 * extraction" open question in this feature's PR/report — no PDF-to-text
 * dependency (e.g. smalot/pdfparser) exists in composer.json yet.
 */
class PayslipExtractionService
{
    protected string $systemPrompt = <<<PROMPT
Sei un assistente che estrae dati strutturati dalle buste paga italiane (payslip).

Dal testo fornito (estratto da un PDF di busta paga), estrai i seguenti campi:
- month: primo giorno del mese di competenza della busta paga, formato ISO YYYY-MM-DD (es. "2026-03-01")
- employer: nome del datore di lavoro/azienda (string, o null se non individuabile)
- gross_amount: retribuzione lorda del mese (numero decimale positivo)
- net_amount: netto in busta pagato al dipendente (numero decimale positivo)
- worked_hours: ore lavorate/retribuite nel mese (numero decimale, o null se non presente)
- inps_contribution: totale contributi INPS trattenuti al dipendente (numero decimale, o null se non presente)
- irpef_withholding: totale ritenute IRPEF trattenute (numero decimale, o null se non presente)
- extra: oggetto JSON con qualsiasi altro dato rilevante trovato nel testo (es. TFR maturato, ferie/permessi residui, bonus, straordinari, ente previdenziale, codice fiscale azienda, ecc.) o {} se nulla di rilevante

REGOLE:
1. Rispondi SOLO con JSON valido, nessun testo aggiuntivo, nessun blocco markdown.
2. gross_amount e net_amount sono obbligatori: se davvero non riesci a determinarli, usa 0 e specifica il motivo in extra.notes.
3. Tutti gli importi sono numeri positivi in euro, con il punto come separatore decimale.
4. Se il mese di competenza non è esplicito, deducilo dal periodo di paga indicato nel testo.

ESEMPIO OUTPUT:
{"month": "2026-03-01", "employer": "Acme SRL", "gross_amount": 2800.00, "net_amount": 2103.45, "worked_hours": 168.0, "inps_contribution": 262.00, "irpef_withholding": 434.55, "extra": {"tfr_maturato": 215.60}}
PROMPT;

    public function __construct(
        protected AIProviderInterface $aiProvider,
        protected PayslipInterface $repository
    ) {}

    /**
     * Extract structured data from payslip text and persist a Payslip row.
     *
     * @throws \RuntimeException if the AI response cannot be parsed or is missing required fields
     */
    public function extractAndStore(User $user, string $text, ?string $sourceFileName = null): Payslip
    {
        $response = $this->aiProvider->chat($this->systemPrompt, $text, [
            'max_tokens' => 800,
            'temperature' => 0.1,
        ]);

        $parsed = $this->parseAIResponse($response);

        if (! $parsed) {
            Log::error('PayslipExtraction: could not parse AI response', [
                'user_id' => $user->id,
                'raw_response' => $response,
            ]);
            throw new \RuntimeException('Impossibile interpretare la risposta AI per la busta paga.');
        }

        if (! isset($parsed['gross_amount']) || ! isset($parsed['net_amount'])) {
            throw new \RuntimeException('Dati insufficienti estratti dalla busta paga (importo lordo/netto mancante).');
        }

        $month = $this->resolveMonth($parsed['month'] ?? null);

        $payslip = $this->repository->create([
            'user_id' => $user->id,
            'month' => $month,
            'employer' => $parsed['employer'] ?? 'Sconosciuto',
            'gross_amount' => (float) $parsed['gross_amount'],
            'net_amount' => (float) $parsed['net_amount'],
            'worked_hours' => isset($parsed['worked_hours']) ? (float) $parsed['worked_hours'] : null,
            'inps_contribution' => isset($parsed['inps_contribution']) ? (float) $parsed['inps_contribution'] : null,
            'irpef_withholding' => isset($parsed['irpef_withholding']) ? (float) $parsed['irpef_withholding'] : null,
            'raw_extracted_json' => $parsed,
            'source_file_name' => $sourceFileName,
        ]);

        Log::info('PayslipExtraction: payslip created', [
            'user_id' => $user->id,
            'payslip_id' => $payslip->id,
            'month' => $month,
        ]);

        return $payslip;
    }

    /**
     * Parse AI response and extract JSON (same tolerant approach as
     * SmartCaptureService::parseAIResponse, kept local since there is no
     * shared trait for it yet).
     */
    protected function parseAIResponse(string $response): ?array
    {
        $response = trim($response);

        if (preg_match('/```(?:json)?\s*([\s\S]*?)\s*```/', $response, $matches)) {
            $response = $matches[1];
        }

        $decoded = json_decode($response, true);

        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        if (preg_match('/\{[\s\S]*\}/', $response, $matches)) {
            $decoded = json_decode($matches[0], true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $decoded;
            }
        }

        return null;
    }

    protected function resolveMonth(?string $month): string
    {
        if ($month) {
            try {
                return Carbon::parse($month)->startOfMonth()->toDateString();
            } catch (\Throwable $e) {
                // fall through to default below
            }
        }

        return Carbon::now()->startOfMonth()->toDateString();
    }
}
