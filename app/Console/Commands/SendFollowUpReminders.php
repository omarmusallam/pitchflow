<?php

namespace App\Console\Commands;

use App\Models\Proposal;
use App\Notifications\FollowUpReminder;
use Illuminate\Console\Command;

class SendFollowUpReminders extends Command
{
    protected $signature = 'proposals:send-reminders';

    protected $description = 'Email owners about proposals whose follow-up reminder is due';

    public function handle(): int
    {
        $sent = 0;

        Proposal::followUpDue()
            ->whereNull('follow_up_reminded_at')
            ->with('workspace.owner')
            ->eachById(function (Proposal $proposal) use (&$sent) {
                // Bookkeeping only: it must not count as activity on the proposal.
                Proposal::withoutTimestamps(fn () => $proposal->update(['follow_up_reminded_at' => now()]));

                $proposal->workspace->owner->notify(new FollowUpReminder($proposal));
                $sent++;
            });

        $this->info("Reminders sent: {$sent}");

        return self::SUCCESS;
    }
}
