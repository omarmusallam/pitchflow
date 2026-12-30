<?php

namespace Tests\Concerns;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesProposals
{
    protected function createProposal(array $attributes = [], ?User $owner = null): Proposal
    {
        $workspace = ($owner ?? User::factory()->create())->workspace()->firstOrFail();
        $client = $workspace->clients()->create(['name' => 'Sara Client', 'email' => 'sara@example.com']);

        $proposal = $workspace->proposals()->create($attributes + [
            'client_id' => $client->id,
            'title' => 'Online store',
            'status' => 'sent',
            'valid_until' => now()->addWeek(),
            'subtotal' => 1500,
            'total' => 1500,
            'public_token' => (string) Str::uuid(),
        ]);

        $proposal->sections()->create(['title' => 'Scope', 'content' => 'Design and build', 'sort_order' => 1]);
        $proposal->items()->create(['name' => 'Development', 'quantity' => 1, 'unit_price' => 1500, 'total' => 1500, 'sort_order' => 1]);

        return $proposal->fresh();
    }

    protected function formData(Proposal $proposal, array $changes = []): array
    {
        return $changes + ['client_id' => $proposal->client_id, 'title' => 'T', 'currency' => 'USD', 'language' => 'en'];
    }

    protected function ownerOf(Proposal $proposal): User
    {
        return $proposal->workspace->owner;
    }

    protected function answer(Proposal $proposal, string $decision, ?string $version = null)
    {
        return $this->post("/p/{$proposal->public_token}/{$decision}", [
            'version' => $version ?? $proposal->fresh()->contentFingerprint(),
            'name' => 'Sara Ali',
        ]);
    }
}
