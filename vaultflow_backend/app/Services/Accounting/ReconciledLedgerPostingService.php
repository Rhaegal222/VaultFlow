<?php

declare(strict_types=1);

namespace App\Services\Accounting;

use App\Contracts\Reconciliation\FinancialPostingPort;
use App\Data\Reconciliation\PostingReceipt;
use App\Data\Reconciliation\PostingRequest;

/** G-01: internal explicit command; not called automatically by P2 or exposed via HTTP. */
final class ReconciledLedgerPostingService implements FinancialPostingPort
{
    public function __construct(private readonly LedgerJournal $journal) {}

    public function post(PostingRequest $request): PostingReceipt
    {
        return $this->journal->postReconciledTransfer($request);
    }
}
