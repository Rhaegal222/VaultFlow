<?php

declare(strict_types=1);

namespace App\Services\FinancialPlanning\MarketData;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * Date-only ECB reference candidate via Frankfurter v2. No live FX price, source verification,
 * automatic inverse, interpolation, or authority to convert a ledger. Disabled until explicit deployment.
 */
final readonly class FrankfurterEcbFxProvider implements FxRateProvider
{
    public function __construct(private ProviderTransportManifest $manifest, private MarketDataHttpTransport $transport)
    {
        $endpoint = $manifest->endpoints['daily_rates'] ?? null;
        if ($manifest->definition->id !== 'frankfurter-ecb' || $manifest->authentication !== null
            || count($manifest->endpoints) !== 1 || $endpoint === null
            || $endpoint->host !== 'api.frankfurter.dev' || $endpoint->path !== '/v2/providers/ecb/rates') {
            throw new InvalidArgumentException('Invalid ECB reference adapter endpoint.');
        }
        foreach ($manifest->definition->capabilities as $capability) {
            if ($capability->kind !== 'fx' || $capability->baseCurrency !== 'EUR' || $capability->delivery !== 'historical') {
                throw new InvalidArgumentException('Unsupported ECB reference capability.');
            }
        }
    }

    public function definition(): MarketDataProviderDefinition
    {
        return $this->manifest->definition;
    }

    public function rate(FxRateRequest $request): FxRateCandidate|MarketDataFailure
    {
        if (! $this->definition()->supports($request->capability) || $request->referenceOn === null) {
            return new MarketDataFailure('unsupported');
        }
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if ($now > $request->knowledgeCutoff || $request->referenceOn > $now->format('Y-m-d')) {
            return new MarketDataFailure('outside_cutoff');
        }
        $capture = $this->transport->getCapture($this->manifest, 'daily_rates', [
            'base' => $request->baseCurrency, 'quotes' => $request->quoteCurrency, 'date' => $request->referenceOn,
        ], 'list');
        if ($capture instanceof MarketDataFailure) {
            return $capture;
        }
        $data = $capture->data;
        $acquiredAt = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        if ($acquiredAt > $request->knowledgeCutoff) {
            return new MarketDataFailure('outside_cutoff');
        }
        if ($data === []) {
            return new MarketDataFailure('missing');
        }
        if (! array_is_list($data) || count($data) !== 1 || ! is_array($data[0])) {
            return new MarketDataFailure('invalid_response');
        }
        $row = $data[0];
        if (($row['base'] ?? null) !== $request->baseCurrency || ($row['quote'] ?? null) !== $request->quoteCurrency
            || ! is_string($row['date'] ?? null) || ! ($row['rate'] ?? null) instanceof ExactJsonNumber) {
            return new MarketDataFailure('invalid_response');
        }
        try {
            FxReferenceDate::validate($row['date']);
            if ($row['date'] !== $request->referenceOn) {
                return new MarketDataFailure('missing');
            }
            $rate = $row['rate']->positiveDecimal();
            if ($rate === null) {
                return new MarketDataFailure('invalid_response');
            }

            return new FxRateCandidate($this->definition()->id, $this->definition()->version,
                $request->baseCurrency, $request->quoteCurrency, $rate, null, null, null,
                $acquiredAt, $acquiredAt, $row['date'], $capture->responseDigest);
        } catch (InvalidArgumentException) {
            return new MarketDataFailure('invalid_response');
        }
    }
}
