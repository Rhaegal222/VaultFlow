<?php

declare(strict_types=1);

namespace App\Data\Auth;

/** Server-derived request context; not a credential and not a durable authorization grant. */
final readonly class CurrentDeviceSession
{
    public function __construct(
        public string $sessionId,
        public int $ownerId,
        public int $generation,
        public string $role,
        public int $credentialId,
    ) {}
}
