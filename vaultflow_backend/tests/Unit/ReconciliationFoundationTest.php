<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Reconciliation\EvidenceReference;
use App\Data\Reconciliation\ExpectedSalaryObligation;
use App\Data\Reconciliation\MinorAmount;
use App\Data\Reconciliation\PostingRequest;
use DateTimeImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ReconciliationFoundationTest extends TestCase
{
    public function test_late_evidence_does_not_enter_earlier_knowledge_cutoff(): void
    {
        $effective = new DateTimeImmutable('2040-01-31T00:00:00Z');
        $known = new DateTimeImmutable('2040-04-15T00:00:00Z');
        $verified = new DateTimeImmutable('2040-04-16T00:00:00Z');
        $source = new EvidenceReference(1, 'source-x', 'revision-x', $effective, $known, $verified);
        $obligation = new ExpectedSalaryObligation(1, 'employment-x', 'employer-x', '2040-01', 'regular', null, null, $source);
        self::assertNull($obligation->dueDate);
        self::assertNull($obligation->expectedNet);
        self::assertFalse($source->availableAt($effective, new DateTimeImmutable('2040-03-01T00:00:00Z')));
        self::assertTrue($source->availableAt($effective, $known));
        self::assertFalse($source->verifiedAtCutoff($known));
        self::assertTrue($source->verifiedAtCutoff($verified));
    }

    public function test_exact_amount_retains_currency_scale_and_observed_zero(): void
    {
        $zero = new MinorAmount(0, 'JPY', 0);
        self::assertSame(0, $zero->minor);
        self::assertFalse($zero->compatibleWith(new MinorAmount(0, 'EUR', 2)));
        self::assertFalse($zero->compatibleWith(new MinorAmount(0, 'JPY', 2)));
    }

    public function test_obligation_rejects_foreign_evidence(): void
    {
        $time = new DateTimeImmutable('2040-01-01');
        $source = new EvidenceReference(2, 'source-x', 'revision-x', $time, $time);
        $this->expectException(InvalidArgumentException::class);
        new ExpectedSalaryObligation(1, 'employment-x', 'employer-x', '2040-01', 'regular', null, null, $source);
    }

    public function test_posting_request_requires_digest(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new PostingRequest(1, 'movement-x', 'revision-x', 'operation-x', 'invalid');
    }
}
