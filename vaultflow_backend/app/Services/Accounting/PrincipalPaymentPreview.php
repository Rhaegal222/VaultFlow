<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Data\Reconciliation\DateRange;
use App\Data\Reconciliation\MinorAmount;
use InvalidArgumentException;

/** BR-10 / LMF-12: exact declared payment components, not settlement or ownership evidence. */
final class PrincipalPaymentPreview
{
    public function preview(string $direction, string $paymentDate, MinorAmount $opening,
        MinorAmount $payment, MinorAmount $principal, MinorAmount $interest, MinorAmount $fees): array
    {
        DateRange::date($paymentDate);
        if (! in_array($direction, ['debt', 'receivable'], true) || $opening->minor < 0 || $payment->minor <= 0) {
            throw new InvalidArgumentException('Invalid principal payment preview.');
        }
        foreach ([$payment, $principal, $interest, $fees] as $component) {
            if (! $opening->compatibleWith($component) || $component->minor < 0) {
                throw new InvalidArgumentException('Invalid payment component denomination or sign.');
            }
        }
        $allocated = bcadd(bcadd((string) $principal->minor, (string) $interest->minor, 0), (string) $fees->minor, 0);
        if (bccomp($allocated, (string) $payment->minor, 0) !== 0 || $principal->minor > $opening->minor) {
            throw new InvalidArgumentException('Payment allocation requires explicit review.');
        }

        return [
            'contract' => 'p3_principal_payment_preview_v1',
            'basis' => 'explicit_declared_components',
            'direction' => $direction,
            'payment_date' => $paymentDate,
            'currency' => $opening->currency,
            'scale' => $opening->scale,
            'declared_opening_principal_minor' => (string) $opening->minor,
            'declared_payment_minor' => (string) $payment->minor,
            'declared_principal_minor' => (string) $principal->minor,
            'declared_interest_minor' => (string) $interest->minor,
            'declared_fees_minor' => (string) $fees->minor,
            'preview_remaining_principal_minor' => bcsub((string) $opening->minor, (string) $principal->minor, 0),
            'verified_outstanding_principal_minor' => null,
            'realized_interest_minor' => null,
            'actual_cash_flow_minor' => null,
            'ownership_verified' => false,
            'posting_authority' => false,
        ];
    }
}
