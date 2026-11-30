<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Data\AI\CaptureDraftFields;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Internal candidate only. Caller must authenticate and authorize the owner. Never posts. */
final class CaptureDraftRegistry
{
    public function create(User $owner, CaptureDraftFields $fields, mixed $consent): array
    {
        $ownerId = $this->ownerId($owner);
        $this->requireConsent($consent);
        return DB::transaction(function () use ($ownerId, $fields): array {
            $this->lockOwner($ownerId);
            $id = (string) Str::uuid();
            DB::table('capture_drafts')->insert(['id' => $id, 'user_id' => $ownerId, 'created_at' => now()]);
            return $this->append($ownerId, $id, 1, $fields);
        });
    }

    public function revise(User $owner, string $draftId, int $expectedRevision, CaptureDraftFields $fields, mixed $consent): array
    {
        $ownerId = $this->ownerId($owner);
        $this->requireConsent($consent);
        $this->requireId($draftId);
        return DB::transaction(function () use ($ownerId, $draftId, $expectedRevision, $fields): array {
            $this->lockOwner($ownerId);
            $draft = DB::table('capture_drafts')->where('id', $draftId)->where('user_id', $ownerId)->lockForUpdate()->first();
            if ($draft === null) {
                $this->deny();
            }
            $latest = DB::table('capture_draft_revisions')->where('draft_id', $draftId)->max('revision');
            if ($latest === null || (int) $latest !== $expectedRevision || $expectedRevision < 1 || $expectedRevision >= 2147483647) {
                $this->deny();
            }
            return $this->append($ownerId, $draftId, $expectedRevision + 1, $fields);
        });
    }

    public function read(User $owner, string $draftId, int $revision): array
    {
        $ownerId = $this->ownerId($owner);
        $this->requireId($draftId);
        $row = DB::table('capture_draft_revisions as r')->join('capture_drafts as d', 'd.id', '=', 'r.draft_id')
            ->where('d.user_id', $ownerId)->where('r.draft_id', $draftId)->where('r.revision', $revision)
            ->first(['r.fields', 'r.payload_digest']);
        if ($row === null) {
            $this->deny();
        }
        $fields = CaptureDraftFields::fromFields(json_decode($row->fields, true, 16, JSON_THROW_ON_ERROR));
        $result = $this->result($ownerId, $draftId, $revision, $fields);
        if (! hash_equals($result['payload_digest'], $row->payload_digest)) {
            $this->deny();
        }
        return $result;
    }

    private function append(int $ownerId, string $id, int $revision, CaptureDraftFields $fields): array
    {
        $result = $this->result($ownerId, $id, $revision, $fields);
        DB::table('capture_draft_revisions')->insert([
            'draft_id' => $id, 'revision' => $revision,
            'fields' => json_encode($fields->fields(), JSON_THROW_ON_ERROR),
            'payload_digest' => $result['payload_digest'], 'consented_at' => now(),
        ]);
        return $result;
    }

    private function result(int $ownerId, string $id, int $revision, CaptureDraftFields $fields): array
    {
        return [
            'contract' => 'capture_draft_v1', 'draft_id' => $id, 'draft_revision' => $revision,
            'fields' => $fields->fields(),
            'payload_digest' => hash('sha256', json_encode([1, 'capture_draft', $ownerId, $id, $revision, $fields->fields()], JSON_THROW_ON_ERROR)),
            'complete_positive_shape' => $fields->completePositiveFields() !== null,
            'review_verified' => false, 'posting_authority' => false, 'notification_authority' => false,
        ];
    }

    /** P3 journal and capture mutations share the persisted owner-first lock. */
    private function lockOwner(int $ownerId): void
    {
        if (DB::table('users')->where('id', $ownerId)->lockForUpdate()->first(['id']) === null) {
            $this->deny();
        }
    }

    private function ownerId(User $owner): int
    {
        if (! $owner->exists || (int) $owner->getKey() < 1) {
            $this->deny();
        }
        return (int) $owner->getKey();
    }

    private function requireId(string $id): void
    {
        if (! Str::isUuid($id) || strtolower($id) !== $id) {
            $this->deny();
        }
    }

    private function requireConsent(mixed $consent): void
    {
        if ($consent !== true) {
            $this->deny();
        }
    }

    private function deny(): never
    {
        throw ValidationException::withMessages(['capture' => 'Capture draft request cannot be accepted.']);
    }
}
