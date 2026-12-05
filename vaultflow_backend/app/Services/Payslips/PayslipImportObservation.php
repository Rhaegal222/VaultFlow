<?php

declare(strict_types=1);

namespace App\Services\Payslips;

use App\Models\User;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Facades\DB;

/** Observe persisted linkage, never execute import or establish retry authority. */
final class PayslipImportObservation
{
    public function observe(User $owner, string $documentId, int $revision): ?array
    {
        // One statement gives a coherent committed snapshot under PostgreSQL READ COMMITTED.
        // Match ownership and exact extraction provenance before reporting a positive result.
        $row = DB::table('financial_documents as d')
            ->leftJoin('payslips as p', function (JoinClause $join) {
                $join->on('p.financial_document_id', '=', 'd.id')
                    ->on('p.user_id', '=', 'd.user_id');
            })
            ->leftJoin('document_extractions as e', function (JoinClause $join) use ($revision) {
                $join->on('e.id', '=', 'p.document_extraction_id')
                    ->on('e.financial_document_id', '=', 'd.id')
                    ->where('e.revision', '=', $revision)
                    ->where('e.parser_id', '=', 'payslip_it_labelled');
            })
            ->leftJoin('document_reviews as v', function (JoinClause $join) {
                $join->on('v.document_extraction_id', '=', 'e.id')
                    ->where('v.decision', '=', 'confirm');
            })
            ->where('d.user_id', $owner->getKey())
            ->where('d.id', $documentId)
            ->first(['d.id as document_id', 'p.id as payslip_id',
                'e.id as extraction_id', 'v.id as review_id']);

        if ($row === null) {
            return null;
        }

        $observed = $row->payslip_id !== null && $row->extraction_id !== null && $row->review_id !== null;

        return [
            'contract' => 'payslip_import_observation_v1',
            'financial_document_id' => $row->document_id,
            'revision' => $revision,
            'import_status' => $observed ? 'observed_imported' : 'not_observed',
            'payslip_id' => $observed ? $row->payslip_id : null,
            'document_extraction_id' => $observed ? $row->extraction_id : null,
            'posting_authority' => false,
            'retry_authority' => false,
        ];
    }
}
