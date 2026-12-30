<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class ProposalRulesTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    public function test_a_new_proposal_is_always_a_draft_with_the_default_validity(): void
    {
        $existing = $this->createProposal();
        $existing->workspace->update(['default_validity_days' => 21]);
        $this->actingAs($this->ownerOf($existing));

        $this->get('/proposals/create')->assertSee('value="'.today()->addDays(21)->toDateString().'"', false);
        $this->post('/proposals', ['client_id' => $existing->client_id, 'title' => 'New one', 'status' => 'accepted'])
            ->assertSessionHasNoErrors();

        $this->assertSame('draft', Proposal::firstWhere('title', 'New one')->status);
    }

    public function test_the_status_cannot_be_changed_through_the_edit_form(): void
    {
        $proposal = $this->createProposal(['status' => 'draft']);

        $this->actingAs($this->ownerOf($proposal))
            ->put("/proposals/{$proposal->id}", ['client_id' => $proposal->client_id, 'title' => 'T', 'status' => 'accepted']);

        $this->assertSame('draft', $proposal->fresh()->status);
    }

    public function test_dates_in_the_past_are_refused_unless_they_were_already_there(): void
    {
        $proposal = $this->createProposal(['status' => 'draft', 'valid_until' => now()->subDays(3)]);
        $data = ['client_id' => $proposal->client_id, 'title' => 'T'];
        $this->actingAs($this->ownerOf($proposal));

        $this->put("/proposals/{$proposal->id}", $data + ['valid_until' => now()->subDay()->toDateString()])->assertSessionHasErrors('valid_until');
        $this->put("/proposals/{$proposal->id}", $data + ['valid_until' => now()->subDays(3)->toDateString()])->assertSessionHasNoErrors();
        $this->post('/proposals', $data + ['valid_until' => '2020-01-01'])->assertSessionHasErrors('valid_until');
    }

    public function test_the_discount_cannot_be_higher_than_the_subtotal(): void
    {
        $proposal = $this->createProposal();
        $data = ['client_id' => $proposal->client_id, 'title' => 'T'];
        $this->actingAs($this->ownerOf($proposal));

        $this->put("/proposals/{$proposal->id}", $data + ['discount' => 1500.01])->assertSessionHasErrors('discount');
        $this->put("/proposals/{$proposal->id}", $data + ['discount' => 1500])->assertSessionHasNoErrors();
        $this->assertSame('0.00', $proposal->fresh()->total);
    }

    public function test_amounts_that_do_not_fit_are_refused(): void
    {
        $proposal = $this->createProposal(['status' => 'draft']);
        $url = "/proposals/{$proposal->id}/items";
        $this->actingAs($this->ownerOf($proposal));

        $this->post($url, ['name' => 'A', 'quantity' => 1000, 'unit_price' => 99999999999])->assertSessionHasErrors('unit_price');
        $this->post($url, ['name' => 'B', 'quantity' => 2, 'unit_price' => 99999999])->assertSessionHasErrors('unit_price');
        // Fits on its own, but not together with the item that is already there.
        $this->post($url, ['name' => 'C', 'quantity' => 1, 'unit_price' => 99999999.99])->assertSessionHasErrors('proposal');

        $this->assertSame(1, $proposal->items()->count());
        $this->assertSame('1500.00', $proposal->fresh()->total);
    }

    public function test_a_change_that_breaks_a_sent_proposal_is_undone(): void
    {
        $proposal = $this->createProposal(['discount' => 100, 'total' => 1400]);
        $item = $proposal->items->first();
        $this->actingAs($this->ownerOf($proposal));

        $this->delete("/proposals/{$proposal->id}/items/{$item->id}")->assertSessionHasErrors('proposal');

        $this->assertModelExists($item);
        $this->assertSame('1400.00', $proposal->fresh()->total);
    }

    public function test_very_long_names_can_register(): void
    {
        foreach ([str_repeat('a', 255), str_repeat('ش', 255), '😀'] as $i => $name) {
            $this->post('/register', [
                'name' => $name, 'email' => "user{$i}@example.com",
                'password' => 'password', 'password_confirmation' => 'password',
            ])->assertRedirect(route('dashboard', absolute: false));
            auth()->logout();
        }

        $this->assertSame(3, User::has('workspace')->count());
    }

    public function test_registration_is_limited(): void
    {
        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/register', ['name' => '']);
        }

        $response->assertTooManyRequests();
    }

    public function test_public_answers_are_limited(): void
    {
        for ($i = 0; $i < 11; $i++) {
            $response = $this->post('/p/unknown/accept');
        }

        $response->assertTooManyRequests();
    }

    public function test_platform_settings_are_one_row_whatever_its_id_is(): void
    {
        PlatformSetting::query()->delete();
        PlatformSetting::forceCreate(['id' => 7, 'app_name' => 'Custom']);

        $this->assertSame('Custom', PlatformSetting::current()->app_name);
        $this->assertSame(1, PlatformSetting::count());
    }

    public function test_pages_send_security_headers(): void
    {
        $proposal = $this->createProposal();

        $this->get("/p/{$proposal->public_token}")
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertSee('noindex');
    }
}
