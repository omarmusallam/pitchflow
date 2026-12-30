<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class ArchivingTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    public function test_removing_a_client_keeps_its_accepted_proposals(): void
    {
        $proposal = $this->createProposal(['status' => 'accepted']);
        $this->actingAs($this->ownerOf($proposal));

        $this->delete("/clients/{$proposal->client_id}")->assertRedirect(route('clients.index'));

        $this->assertSoftDeleted($proposal->client);
        $this->get("/proposals/{$proposal->id}")->assertOk()->assertSee('Sara Client');
        $this->get("/p/{$proposal->public_token}")->assertOk()->assertSee('Sara Client');
        $this->get('/clients')->assertDontSee('Sara Client');
        $this->get('/clients?quick=archived')->assertSee('Sara Client')->assertSee('Restore');
    }

    public function test_a_client_can_be_restored(): void
    {
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));
        $proposal->client->delete();

        $this->post("/clients/{$proposal->client_id}/restore")->assertRedirect(route('clients.show', $proposal->client_id));

        $this->assertNotSoftDeleted($proposal->client);
    }

    public function test_an_archived_proposal_is_hidden_until_it_is_restored(): void
    {
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));

        $this->delete("/proposals/{$proposal->id}")->assertRedirect(route('proposals.index'));

        $this->assertSoftDeleted($proposal);
        $this->get("/p/{$proposal->public_token}")->assertNotFound();
        $this->answer(Proposal::withTrashed()->find($proposal->id), 'accept', 'x')->assertNotFound();
        $this->get('/proposals')->assertDontSee('Online store');
        $this->get('/proposals?quick=archived')->assertSee('Online store')->assertSee('Restore');

        $this->post("/proposals/{$proposal->id}/restore")->assertRedirect(route('proposals.show', $proposal));
        $this->get("/p/{$proposal->public_token}")->assertOk();
    }

    public function test_nobody_can_restore_records_of_someone_else(): void
    {
        $proposal = $this->createProposal();
        $client = $proposal->client;
        $proposal->delete();
        $client->delete();

        $this->actingAs(User::factory()->create());
        $this->post("/proposals/{$proposal->id}/restore")->assertForbidden();
        $this->post("/clients/{$client->id}/restore")->assertForbidden();
    }

    public function test_an_archived_client_stays_on_its_proposal_but_cannot_be_chosen_again(): void
    {
        $proposal = $this->createProposal(['status' => 'draft']);
        $owner = $this->ownerOf($proposal);
        $other = $this->createProposal(['status' => 'draft'], $owner);
        $proposal->client->delete();
        $data = ['title' => 'Same client', 'currency' => 'USD', 'language' => 'en', 'valid_until' => $proposal->valid_until->toDateString()];

        $this->actingAs($owner);
        $this->get("/proposals/{$proposal->id}/edit")->assertOk()->assertSee('(archived)');
        $this->put("/proposals/{$proposal->id}", $data + ['client_id' => $proposal->client_id])->assertSessionHasNoErrors();
        $this->put("/proposals/{$other->id}", $data + ['client_id' => $proposal->client_id])->assertSessionHasErrors('client_id');
        $this->post('/proposals', $data + ['client_id' => $proposal->client_id])->assertSessionHasErrors('client_id');
        $this->assertSame(1, Client::count());
    }
}
