<?php

declare(strict_types=1);

namespace App\Enums;

enum DocumentStatus: string
{
    case Received = 'received';
    case Pending = 'pending';
    case Processing = 'processing';
    case Extracted = 'extracted';
    case RequiresReview = 'requires_review';
    case Validated = 'validated';
    case Rejected = 'rejected';
    case Failed = 'failed';

    public function permits(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Received => [self::Pending, self::Processing, self::Rejected],
            self::Pending => [self::Processing, self::Rejected],
            self::Processing => [self::Extracted, self::RequiresReview, self::Failed],
            self::Extracted => [self::RequiresReview, self::Rejected],
            self::RequiresReview => [self::Validated, self::Rejected, self::Pending, self::Processing],
            self::Validated => [self::Pending],
            self::Rejected, self::Failed => [self::Pending, self::Processing],
        }, true);
    }
}
