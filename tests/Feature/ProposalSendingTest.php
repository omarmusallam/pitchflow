<?php

namespace Tests\Feature;

use App\Mail\ProposalMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class ProposalSendingTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    private array $message = [
        'recipient_email' => 'sara@example.com',
        'subject' => 'Your proposal',
        'message' => "مرحبا <b>Sara</b>\nPlease have a look.",
    ];

    public function test_a_proposal_is_emailed_and_then_marked_as_sent(): void
    {
        Mail::fake();
        $proposal = $this->createProposal(['status' => 'draft']);

        $this->actingAs($this->ownerOf($proposal))
            ->post("/proposals/{$proposal->id}/send-email", $this->message)
            ->assertRedirect(route('proposals.show', $proposal))->assertSessionHas('success');

        Mail::assertSent(ProposalMail::class, fn (ProposalMail $mail) => $mail->hasTo('sara@example.com') && $mail->hasSubject('Your proposal'));
        $this->assertSame('sent', $proposal->fresh()->status);
        $this->assertNotNull($proposal->fresh()->sent_at);
        $this->assertDatabaseHas('proposal_activities', ['label' => 'Proposal sent by email']);
    }

    public function test_the_email_names_the_sender_and_escapes_the_message(): void
    {
        $proposal = $this->createProposal();
        $proposal->workspace->update(['brand_name' => 'Bright Studio', 'company_email' => 'hello@bright.test']);
        $mail = new ProposalMail($proposal->fresh(), 'Subject', $this->message['message']);

        $mail->assertHasReplyTo('hello@bright.test');
        $mail->assertFrom(config('mail.from.address'), 'Bright Studio via PitchFlow');
        $mail->assertSeeInHtml('Bright Studio');
        $mail->assertSeeInHtml(route('proposals.public', $proposal->public_token));
        $mail->assertDontSeeInHtml('<b>Sara</b>', false);
        $mail->assertSeeInText(route('proposals.public', $proposal->public_token));
    }

    public function test_a_failed_email_does_not_mark_the_proposal_as_sent(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new TransportException('Connection refused'));
        $proposal = $this->createProposal(['status' => 'draft']);

        $this->actingAs($this->ownerOf($proposal))
            ->post("/proposals/{$proposal->id}/send-email", $this->message)
            ->assertRedirect(route('proposals.send-screen', $proposal))
            ->assertSessionHas('error')->assertSessionHasInput('subject', 'Your proposal');

        $this->assertSame('draft', $proposal->fresh()->status);
    }

    public function test_proposals_that_are_not_ready_cannot_be_sent_in_any_way(): void
    {
        Mail::fake();
        $empty = $this->createProposal(['status' => 'draft', 'subtotal' => 0, 'total' => 0]);
        $empty->sections()->delete();
        $empty->items()->delete();
        $expired = $this->createProposal(['status' => 'draft', 'valid_until' => now()->subDay()]);
        $discounted = $this->createProposal(['status' => 'draft', 'discount' => 1500.01]);

        foreach ([$empty, $expired, $discounted] as $proposal) {
            $this->actingAs($this->ownerOf($proposal));
            $this->get("/proposals/{$proposal->id}/send-screen")->assertOk()->assertSee('This proposal is not ready to be sent');

            foreach (['send', 'send-email', 'prepare-email-draft'] as $action) {
                $this->post("/proposals/{$proposal->id}/{$action}", $this->message)->assertSessionHas('error');
            }
            $this->assertSame('draft', $proposal->fresh()->status);
        }
        Mail::assertNothingSent();
    }

    public function test_an_answered_proposal_cannot_be_sent_again(): void
    {
        Mail::fake();
        $proposal = $this->createProposal(['status' => 'accepted']);
        $this->actingAs($this->ownerOf($proposal));

        foreach (['send', 'send-email', 'prepare-email-draft'] as $action) {
            $this->post("/proposals/{$proposal->id}/{$action}", $this->message);
        }

        Mail::assertNothingSent();
        $this->assertSame('accepted', $proposal->fresh()->status);
    }

    public function test_nobody_can_send_or_answer_for_someone_else(): void
    {
        Mail::fake();
        $proposal = $this->createProposal();
        $this->actingAs(User::factory()->create());

        $this->post("/proposals/{$proposal->id}/send-email", $this->message)->assertForbidden();
        $this->post("/proposals/{$proposal->id}/decision", ['decision' => 'accepted'])->assertForbidden();
        $this->put("/proposals/{$proposal->id}", ['discount' => 99999])->assertForbidden();
        Mail::assertNothingSent();
    }

    public function test_sending_is_limited(): void
    {
        Mail::fake();
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));

        for ($i = 0; $i < 6; $i++) {
            $response = $this->post("/proposals/{$proposal->id}/send-email", $this->message);
        }

        $response->assertSessionHas('error', 'You reached the sending limit. Please try again later.');
        Mail::assertSentCount(5);
    }

    public function test_the_message_uses_the_signature_from_the_settings(): void
    {
        $proposal = $this->createProposal();
        $proposal->workspace->update(['email_signature' => 'Warm regards, Bright Studio']);

        $this->actingAs($this->ownerOf($proposal))
            ->get("/proposals/{$proposal->id}/send-screen")->assertSee('Warm regards, Bright Studio');
    }

    public function test_the_owner_can_record_an_answer_given_elsewhere(): void
    {
        $proposal = $this->createProposal();
        $draft = $this->createProposal(['status' => 'draft'], $this->ownerOf($proposal));
        $this->actingAs($this->ownerOf($proposal));

        $this->post("/proposals/{$proposal->id}/decision", ['decision' => 'accepted'])->assertSessionHas('success');
        $this->post("/proposals/{$draft->id}/decision", ['decision' => 'accepted'])->assertSessionHas('error');
        $this->post("/proposals/{$proposal->id}/decision", ['decision' => 'rejected']);

        $this->assertSame('accepted', $proposal->fresh()->status);
        $this->assertSame('draft', $draft->fresh()->status);
    }
}
