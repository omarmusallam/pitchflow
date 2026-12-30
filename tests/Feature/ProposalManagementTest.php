<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class ProposalManagementTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    public function test_totals_follow_the_items_and_the_discount(): void
    {
        $proposal = $this->createProposal(['discount' => 100]);

        $this->actingAs($this->ownerOf($proposal))
            ->post("/proposals/{$proposal->id}/items", ['name' => 'Support', 'quantity' => 2, 'unit_price' => 50.25]);

        $this->assertSame('1600.50', $proposal->fresh()->subtotal);
        $this->assertSame('1500.50', $proposal->fresh()->total);
    }

    public function test_an_answered_proposal_is_locked(): void
    {
        foreach (['accepted', 'rejected'] as $status) {
            $proposal = $this->createProposal(['status' => $status]);
            $section = $proposal->sections->first();
            $item = $proposal->items->first();
            $before = $proposal->contentFingerprint();
            $url = "/proposals/{$proposal->id}";
            $itemData = ['name' => 'X', 'quantity' => 1, 'unit_price' => 9999];

            $this->actingAs($this->ownerOf($proposal));
            $responses = [
                $this->get("{$url}/edit"),
                $this->put($url, $this->formData($proposal, ['title' => 'Changed'])),
                $this->get("{$url}/items/create"),
                $this->post("{$url}/items", $itemData),
                $this->get("{$url}/items/{$item->id}/edit"),
                $this->put("{$url}/items/{$item->id}", $itemData),
                $this->delete("{$url}/items/{$item->id}"),
                $this->get("{$url}/sections/create"),
                $this->post("{$url}/sections", ['title' => 'X']),
                $this->get("{$url}/sections/{$section->id}/edit"),
                $this->put("{$url}/sections/{$section->id}", ['title' => 'X']),
                $this->delete("{$url}/sections/{$section->id}"),
            ];

            foreach ($responses as $response) {
                $response->assertRedirect(route('proposals.show', $proposal));
            }

            $this->assertSame($before, $proposal->fresh()->contentFingerprint());
            $this->assertSame($status, $proposal->fresh()->status);
            $this->get($url)->assertOk()->assertSee('Reopen Proposal')->assertDontSee('Edit Proposal');
        }
    }

    public function test_the_owner_can_reopen_send_and_get_a_new_answer(): void
    {
        $proposal = $this->createProposal(['status' => 'accepted']);
        $this->actingAs($this->ownerOf($proposal));

        $this->post("/proposals/{$proposal->id}/reopen")->assertSessionHas('success');
        $this->assertSame('draft', $proposal->fresh()->status);
        $this->assertDatabaseHas('proposal_activities', ['proposal_id' => $proposal->id, 'type' => 'proposal_reopened']);

        $this->get("/proposals/{$proposal->id}/edit")->assertOk();
        $this->post("/proposals/{$proposal->id}/send");
        auth()->logout();
        $this->answer($proposal, 'accept');

        $this->assertSame('accepted', $proposal->fresh()->status);
    }

    public function test_an_open_proposal_cannot_be_reopened(): void
    {
        $proposal = $this->createProposal();

        $this->actingAs($this->ownerOf($proposal))
            ->post("/proposals/{$proposal->id}/reopen")->assertSessionHas('error');

        $this->assertSame('sent', $proposal->fresh()->status);
    }

    public function test_other_users_cannot_reach_a_proposal(): void
    {
        $proposal = $this->createProposal(['status' => 'accepted']);
        $item = $proposal->items->first();
        $url = "/proposals/{$proposal->id}";

        $this->actingAs(User::factory()->create());

        foreach (['', '/edit', '/preview', '/pdf', '/pdf/view', '/send-screen', '/delivery-center', '/items/create', '/sections/create'] as $page) {
            $this->get($url.$page)->assertForbidden();
        }
        foreach (['/send', '/reopen', '/regenerate-token', '/items', '/sections'] as $action) {
            $this->post($url.$action, ['name' => 'X', 'title' => 'X', 'quantity' => 1, 'unit_price' => 1])->assertForbidden();
        }
        $this->delete("{$url}/items/{$item->id}")->assertForbidden();
        $this->delete($url)->assertForbidden();
    }

    public function test_a_draft_warns_the_owner_before_sharing_the_link(): void
    {
        $proposal = $this->createProposal(['status' => 'draft']);
        $this->actingAs($this->ownerOf($proposal));

        foreach (['', '/delivery-center', '/send-screen'] as $page) {
            $this->get("/proposals/{$proposal->id}{$page}")
                ->assertOk()->assertSee('This proposal is still a draft')->assertDontSee('mail.google.com');
        }

        $this->followingRedirects()
            ->post("/proposals/{$proposal->id}/prepare-email-draft", [
                'recipient_email' => 'sara@example.com', 'subject' => 'Hi', 'message' => 'Link',
            ])
            ->assertSee('mail.google.com')->assertDontSee('This proposal is still a draft');
        $this->assertSame('sent', $proposal->fresh()->status);
    }

    public function test_every_proposal_page_opens(): void
    {
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));

        foreach (['/dashboard', '/proposals', '/proposals/create', '/clients', '/workspace-settings', '/search?q=store'] as $page) {
            $this->get($page)->assertOk();
        }
        foreach (['', '/edit', '/preview', '/send-screen', '/delivery-center'] as $page) {
            $this->get("/proposals/{$proposal->id}{$page}")->assertOk();
        }
    }

    public function test_brand_colors_must_be_hex_colors(): void
    {
        $user = User::factory()->create();
        $data = ['name' => 'Studio', 'default_validity_days' => 7, 'default_currency' => 'USD', 'default_language' => 'en', 'default_tax_rate' => 0];

        $this->actingAs($user)->patch('/workspace-settings', $data + ['primary_color' => 'red;x:y'])
            ->assertSessionHasErrors('primary_color');
        $this->actingAs($user)->patch('/workspace-settings', $data + ['primary_color' => '#0EA5E9'])
            ->assertSessionHasNoErrors();
    }
}
