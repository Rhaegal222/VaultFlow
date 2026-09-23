<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

class InsightsDigestMail extends Mailable implements ShouldQueue
{
    use Queueable;

    /**
     * @param Collection<int, \App\Models\FinancialInsight> $insights
     */
    public function __construct(public Collection $insights)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'VaultFlow — riepilogo settimanale normative e strategie',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.insights-digest',
            with: ['insights' => $this->insights],
        );
    }
}
