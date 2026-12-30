<?php

namespace App\Notifications;

use App\Models\Proposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The reminder an owner asked for by snoozing a proposal.
 */
class FollowUpReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public readonly Proposal $proposal)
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

    /**
     * The client may have answered while the message waited in the queue.
     */
    public function shouldSend(object $notifiable, string $channel): bool
    {
        return in_array($this->proposal->status, ['sent', 'viewed'], true);
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject('Time to follow up: '.$this->proposal->title)
            ->line('You asked to be reminded about this proposal. Your client has not answered yet.');

        if ($this->proposal->follow_up_note) {
            $message->line('Your note: '.$this->proposal->follow_up_note);
        }

        return $message->action('Open proposal', route('proposals.show', $this->proposal));
    }
}
