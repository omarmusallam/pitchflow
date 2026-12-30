<?php

namespace Tests\Feature;

use App\Notifications\FollowUpReminder;
use App\Notifications\ProposalAnswered;
use App\Notifications\ProposalViewed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class NotificationsAndRemindersTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    public function test_the_owner_hears_about_the_first_view_only(): void
    {
        $proposal = $this->createProposal();

        $this->get("/p/{$proposal->public_token}");
        $this->get("/p/{$proposal->public_token}");

        Notification::assertSentToTimes($this->ownerOf($proposal), ProposalViewed::class, 1);
    }

    public function test_link_previews_are_not_counted_as_a_view(): void
    {
        $proposal = $this->createProposal();

        foreach (['WhatsApp/2.23.20.0', 'TelegramBot (like TwitterBot)', 'facebookexternalhit/1.1'] as $agent) {
            $this->get("/p/{$proposal->public_token}", ['User-Agent' => $agent])->assertOk();
        }

        Notification::assertNothingSent();
        $this->assertSame('sent', $proposal->fresh()->status);
    }

    public function test_the_owner_hears_about_the_answer(): void
    {
        $proposal = $this->createProposal();

        $this->answer($proposal, 'accept');

        Notification::assertSentTo(
            $this->ownerOf($proposal),
            fn (ProposalAnswered $notification) => $notification->decision === 'accepted'
                && str_contains($notification->toMail($this->ownerOf($proposal))->render(), 'accepted the proposal')
        );
    }

    public function test_a_due_reminder_is_sent_once(): void
    {
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));
        $this->post("/proposals/{$proposal->id}/snooze-follow-up", ['days' => 3]);

        $this->artisan('proposals:send-reminders');
        Notification::assertNothingSent();

        $this->travel(3)->days();
        $this->artisan('proposals:send-reminders');
        $this->artisan('proposals:send-reminders');
        Notification::assertSentToTimes($this->ownerOf($proposal), FollowUpReminder::class, 1);

        // A new snooze asks for a new reminder.
        $this->post("/proposals/{$proposal->id}/snooze-follow-up", ['days' => 1]);
        $this->travel(1)->days();
        $this->artisan('proposals:send-reminders');
        Notification::assertSentToTimes($this->ownerOf($proposal), FollowUpReminder::class, 2);
    }

    public function test_answered_and_archived_proposals_get_no_reminder(): void
    {
        $this->createProposal(['status' => 'accepted', 'follow_up_remind_at' => now()->subHour()]);
        $this->createProposal(['follow_up_remind_at' => now()->subHour()])->delete();

        $this->artisan('proposals:send-reminders');

        Notification::assertNothingSent();
    }

    public function test_a_waiting_reminder_is_dropped_when_the_client_answers(): void
    {
        $proposal = $this->createProposal();
        $this->assertTrue((new FollowUpReminder($proposal))->shouldSend($proposal, 'mail'));

        $proposal->status = 'accepted';
        $this->assertFalse((new FollowUpReminder($proposal))->shouldSend($proposal, 'mail'));
    }

    public function test_snoozing_silences_the_alerts_until_the_reminder_is_due(): void
    {
        $proposal = $this->createProposal();
        $owner = $this->ownerOf($proposal);
        $this->travel(8)->days();
        $this->actingAs($owner);

        $this->get('/proposals?alert=stale_sent')->assertSee('Online store');

        $proposal->timestamps = false;
        $proposal->update(['follow_up_remind_at' => now()->addDay()]);
        $this->get('/proposals?alert=stale_sent')->assertDontSee('Online store');
        $this->get('/dashboard')->assertViewHas('followUpDueCount', 0)->assertViewHas('staleSentCount', 0);

        $this->travel(2)->days();
        $this->get('/proposals?alert=follow_up_due')->assertSee('Online store');
        $this->get('/dashboard')->assertViewHas('followUpDueCount', 1);

        $this->post("/proposals/{$proposal->id}/follow-up");
        $this->get('/dashboard')->assertViewHas('followUpDueCount', 0);
    }
}
