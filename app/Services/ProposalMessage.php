<?php

namespace App\Services;

use App\Models\Proposal;

/**
 * The email an owner sends to a client, before they edit it.
 */
class ProposalMessage
{
    public function __construct(private readonly Proposal $proposal) {}

    public function recipient(): string
    {
        return $this->proposal->client?->email ?? '';
    }

    public function subject(): string
    {
        return 'Proposal: '.$this->proposal->title;
    }

    public function body(): string
    {
        return implode("\n\n", [
            'Hi '.$this->proposal->client?->name.',',
            "I hope you're doing well.",
            'Please review your proposal using the secure link below:',
            route('proposals.public', $this->proposal->public_token),
            'If you have any questions, feel free to reply and I’ll be happy to help.',
            $this->signature(),
        ]);
    }

    public static function gmailUrl(string $recipient, string $subject, string $body): string
    {
        return 'https://mail.google.com/mail/?'.http_build_query([
            'view' => 'cm', 'fs' => 1, 'to' => $recipient, 'su' => $subject, 'body' => $body,
        ]);
    }

    private function signature(): string
    {
        $workspace = $this->proposal->workspace;

        return $workspace->email_signature ?: "Best regards,\n".$workspace->owner->name;
    }
}
