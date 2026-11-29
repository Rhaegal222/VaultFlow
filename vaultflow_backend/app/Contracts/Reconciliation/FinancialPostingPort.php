<?php

declare(strict_types=1);

namespace App\Contracts\Reconciliation;

use App\Data\Reconciliation\PostingReceipt;
use App\Data\Reconciliation\PostingRequest;

/** G-01. P3 owns the implementation; do not bind a no-op adapter in production.
 * Reauthorize before replay, reject changed digest, atomically lock/revalidate
 * evidence and ledger, and link imported legs without creating duplicate postings.
 */
interface FinancialPostingPort
{
    public function post(PostingRequest $request): PostingReceipt;
}
