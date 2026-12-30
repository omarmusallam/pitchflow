<?php

namespace App\Mail;

use App\Models\Proposal;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ProposalMail extends Mailable
{
    public function __construct(
        public readonly Proposal $proposal,
        private readonly string $subjectLine,
        public readonly string $body,
    ) {
        $this->locale($proposal->language);
    }

    public function envelope(): Envelope
    {
        $workspace = $this->proposal->workspace;
        $sender = $workspace->displayName();

        return new Envelope(
            // The platform sends the message, so it is named as well.
            from: new Address(config('mail.from.address'), $sender.' via '.platform_settings()->app_name),
            replyTo: [new Address($workspace->company_email ?: $workspace->owner->email, $sender)],
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.proposal',
            text: 'emails.proposal-text',
            with: ['url' => route('proposals.public', $this->proposal->public_token)],
        );
    }
}
