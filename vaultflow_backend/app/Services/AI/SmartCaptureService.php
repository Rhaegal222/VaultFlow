<?php

declare(strict_types=1);

namespace App\Services\AI;

use App\Data\AI\SmartCaptureInputData;
use App\Models\User;

/**
 * Temporary fail-closed boundary, #36.
 * Neither model output nor user text is authority to create an accounting entry.
 * Re-enable only through the reviewed draft and explicit P3 confirmation contract.
 */
class SmartCaptureService
{
    public const HOLD_CODE = 'SMART_CAPTURE_REVIEW_REQUIRED';

    public function process(User $user, #[\SensitiveParameter] SmartCaptureInputData $input): array
    {
        return [
            'success' => false,
            'code' => self::HOLD_CODE,
            'error' => 'Acquisizione sospesa in attesa della conferma contabile sicura.',
        ];
    }
}
