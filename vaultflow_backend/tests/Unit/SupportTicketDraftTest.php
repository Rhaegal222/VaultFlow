<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Data\Support\SupportTicketDraft;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class SupportTicketDraftTest extends TestCase
{
    public function test_explicit_fields_preserve_plain_text_and_unicode_boundaries(): void
    {
        foreach ([
            ['subject' => 'Synthetic request', 'message' => "First line\nSecond line"],
            ['message' => str_repeat('界', 4000), 'subject' => str_repeat('界', 160)],
        ] as $attributes) {
            $draft = SupportTicketDraft::fromAttributes($attributes);
            self::assertSame($attributes['subject'], $draft->subject);
            self::assertSame($attributes['message'], $draft->message);
        }
    }

    public function test_privileged_or_unreviewed_fields_are_rejected(): void
    {
        foreach (['id', 'owner_id', 'user_id', 'staff_id', 'role', 'status',
            'revision', 'priority', 'category', 'attachment', 'created_at'] as $field) {
            $this->reject(['subject' => 'Synthetic', 'message' => 'Fixture', $field => true]);
        }
        $this->reject([]);
        $this->reject(['subject' => 'Synthetic']);
        $this->reject(['subject' => 'Synthetic', 'Message' => 'Fixture']);
    }

    public function test_text_type_encoding_and_size_fail_closed(): void
    {
        foreach ([null, false, 1, [], '', ' ', "\u{200B}", "\xFF", "bad\0text",
            "bad\rtext", "bad\ttext", "bad\nsubject", str_repeat('界', 161)] as $subject) {
            $this->reject(['subject' => $subject, 'message' => 'Fixture']);
        }
        foreach ([null, [], '', "\n\n", "\xFF", "bad\0text", "bad\rtext",
            str_repeat('界', 4001), str_repeat('x', 16001)] as $message) {
            $this->reject(['subject' => 'Synthetic', 'message' => $message]);
        }
    }

    private function reject(array $attributes): void
    {
        try {
            SupportTicketDraft::fromAttributes($attributes);
            self::fail('Invalid ticket draft accepted.');
        } catch (InvalidArgumentException $exception) {
            self::assertSame('Invalid support ticket draft.', $exception->getMessage());
        }
    }
}
