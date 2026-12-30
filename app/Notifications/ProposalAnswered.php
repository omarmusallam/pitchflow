<?php

namespace App\Notifications;

use App\Models\Proposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells the owner what the client decided.
 */
class ProposalAnswered extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly Proposal $proposal, public readonly string $decision)
    {
        $this->afterCommit();
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Proposal '.$this->decision.': '.$this->proposal->title)
            ->line(($this->proposal->decided_by_name ?: 'Your client').' '.$this->decision.' the proposal with a total of '.$this->proposal->money($this->proposal->total).'.');

        if ($this->decision === 'accepted') {
            $message->success();
        }

        if ($this->proposal->decision_note) {
            $message->line('Reason: '.$this->proposal->decision_note);
        }

        return $message->action('Open proposal', route('proposals.show', $this->proposal));
    }
}
