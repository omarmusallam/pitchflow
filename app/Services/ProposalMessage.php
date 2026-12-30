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
        return $this->text('mail_subject', ['title' => $this->proposal->title]);
    }

    public function body(): string
    {
        return implode("\n\n", [
            $this->text('mail_hello', ['name' => $this->proposal->client?->name]),
            $this->text('mail_hope'),
            $this->text('mail_link'),
            route('proposals.public', $this->proposal->public_token),
            $this->text('mail_questions'),
            $this->signature(),
        ]);
    }

    /**
     * @param  array<string, string|null>  $replace
     */
    private function text(string $key, array $replace = []): string
    {
        return __("client.{$key}", $replace, $this->proposal->language);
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

        return $workspace->email_signature ?: $this->text('mail_regards')."\n".$workspace->owner->name;
    }
}
