<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class PublicProposalTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    public function test_a_client_can_view_and_accept_a_proposal(): void
    {
        $proposal = $this->createProposal();

        $this->get("/p/{$proposal->public_token}")->assertOk()->assertSee('Accept Proposal');
        $this->assertSame('viewed', $proposal->fresh()->status);

        $this->answer($proposal, 'accept')->assertSessionHas('public_success');
        $this->assertSame('accepted', $proposal->fresh()->status);
        $this->assertDatabaseHas('proposal_activities', ['proposal_id' => $proposal->id, 'type' => 'proposal_accepted']);
    }

    public function test_a_client_can_reject_a_proposal(): void
    {
        $proposal = $this->createProposal();

        $this->answer($proposal, 'reject');

        $this->assertSame('rejected', $proposal->fresh()->status);
    }

    public function test_the_form_on_the_page_carries_the_version_that_was_shown(): void
    {
        $proposal = $this->createProposal();

        $this->get("/p/{$proposal->public_token}")
            ->assertSee('value="'.$proposal->contentFingerprint().'"', false);
    }

    public function test_an_answer_is_final(): void
    {
        $proposal = $this->createProposal();

        $this->answer($proposal, 'accept');
        $this->answer($proposal, 'reject')->assertSessionHas('public_notice');

        $this->assertSame('accepted', $proposal->fresh()->status);
    }

    public function test_internal_notes_are_never_shown_to_the_client(): void
    {
        $proposal = $this->createProposal(['notes' => 'SECRET-MARGIN', 'follow_up_note' => 'SECRET-FOLLOW-UP']);

        $this->get("/p/{$proposal->public_token}")->assertOk()->assertDontSee('SECRET-');
        $this->actingAs($this->ownerOf($proposal));
        $this->get("/proposals/{$proposal->id}/preview")->assertOk()->assertDontSee('SECRET-');
        $this->get("/proposals/{$proposal->id}")->assertOk()->assertSee('SECRET-MARGIN');
    }

    public function test_an_expired_proposal_cannot_be_answered(): void
    {
        $proposal = $this->createProposal(['valid_until' => now()->subDay()]);

        $this->get("/p/{$proposal->public_token}")
            ->assertOk()->assertSee('This proposal expired on')->assertDontSee('Accept Proposal');
        $this->answer($proposal, 'accept')->assertSessionHas('public_notice');

        $this->assertSame('viewed', $proposal->fresh()->status);
    }

    public function test_a_proposal_can_still_be_accepted_on_its_last_day(): void
    {
        $proposal = $this->createProposal(['valid_until' => now()->toDateString()]);
        $this->travelTo(now()->endOfDay()->subMinute());

        $this->answer($proposal, 'accept');

        $this->assertSame('accepted', $proposal->fresh()->status);
    }

    public function test_a_draft_is_not_available_to_the_client(): void
    {
        $proposal = $this->createProposal(['status' => 'draft', 'title' => 'Hidden title']);

        $this->get("/p/{$proposal->public_token}")
            ->assertNotFound()->assertSee('This proposal is not available')->assertDontSee('Hidden title');
        $this->answer($proposal, 'accept')->assertNotFound();

        $this->assertSame('draft', $proposal->fresh()->status);
    }

    public function test_the_owner_can_look_without_being_counted_as_the_client(): void
    {
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));

        $this->get("/p/{$proposal->public_token}")->assertOk()->assertDontSee('Accept Proposal');
        $this->answer($proposal, 'accept')->assertSessionHas('public_notice');

        $this->assertSame('sent', $proposal->fresh()->status);
    }

    public function test_a_client_cannot_accept_a_price_that_changed_after_the_page_was_opened(): void
    {
        $proposal = $this->createProposal();
        $seen = $proposal->contentFingerprint();

        $this->actingAs($this->ownerOf($proposal))
            ->post("/proposals/{$proposal->id}/items", ['name' => 'Extra', 'quantity' => 1, 'unit_price' => 900]);
        auth()->logout();

        $this->answer($proposal, 'accept', $seen)->assertSessionHas('public_notice');
        $this->assertSame('sent', $proposal->fresh()->status);

        $this->answer($proposal, 'accept');
        $this->assertSame('accepted', $proposal->fresh()->status);
    }

    public function test_the_page_shows_the_brand_of_the_sender(): void
    {
        $proposal = $this->createProposal();
        $proposal->workspace->update([
            'brand_name' => 'Bright Studio', 'primary_color' => '#0EA5E9',
            'company_email' => 'hello@bright.test', 'proposal_footer' => 'Thank you',
        ]);

        $this->get("/p/{$proposal->public_token}")
            ->assertSee('Bright Studio')->assertSee('#0EA5E9')
            ->assertSee('hello@bright.test')->assertSee('Thank you');

        $proposal->workspace->update(['show_branding_on_public_pages' => false]);

        $this->get("/p/{$proposal->public_token}")
            ->assertDontSee('Bright Studio')->assertDontSee('#0EA5E9')->assertDontSee('hello@bright.test');
    }

    public function test_an_invalid_stored_color_never_reaches_the_page(): void
    {
        $proposal = $this->createProposal();
        $proposal->workspace->update(['primary_color' => 'red;x:y']);

        $this->get("/p/{$proposal->public_token}")->assertOk()->assertDontSee('red;x:y');
    }
}
