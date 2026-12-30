<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\ProposalTemplate;
use App\Support\StarterTemplates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class TemplatesAndCopiesTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    public function test_a_copy_is_a_fresh_draft_with_the_same_content(): void
    {
        $proposal = $this->createProposal([
            'status' => 'accepted', 'decided_at' => now(), 'decided_by_name' => 'Sara', 'currency' => 'SAR',
            'language' => 'ar', 'tax_rate' => 15, 'discount' => 500, 'title' => str_repeat('ع', 255),
        ]);

        $this->actingAs($this->ownerOf($proposal))->post("/proposals/{$proposal->id}/duplicate")->assertSessionHas('success');

        $copy = Proposal::with(['sections', 'items'])->latest('id')->first();
        $this->assertNotSame($proposal->public_token, $copy->public_token);
        $this->assertSame(['draft', null, 'SAR', 'ar', '1150.00'], [$copy->status, $copy->decided_by_name, $copy->currency, $copy->language, $copy->total]);
        $this->assertSame('Design and build', $copy->sections->sole()->content);
        $this->assertCount(1, $proposal->fresh()->sections);
    }

    public function test_a_proposal_can_become_a_template_and_be_used_again(): void
    {
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));

        $this->post("/proposals/{$proposal->id}/template")->assertRedirect(route('templates.index'));
        $template = ProposalTemplate::sole();
        $this->patch("/templates/{$template->id}", ['name' => 'Store'])->assertSessionHas('success');
        $this->get('/templates')->assertSee('Store');
        $this->get("/proposals/create?template=own:{$template->id}")->assertOk()->assertSee('value="own:'.$template->id.'" selected', false);

        $this->post('/proposals', $this->formData($proposal, ['title' => 'From template', 'template' => "own:{$template->id}"]))->assertSessionHasNoErrors();
        $created = Proposal::firstWhere('title', 'From template');
        $this->assertSame('1500.00', $created->total);
        $this->assertSame(1, $created->sections()->count());

        $this->delete("/templates/{$template->id}");
        $this->assertSame(0, ProposalTemplate::count());
        $this->assertModelExists($created);
    }

    public function test_every_starter_works_in_both_languages_but_needs_prices(): void
    {
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));

        foreach (array_keys(StarterTemplates::names()) as $key) {
            foreach (['en', 'ar'] as $language) {
                $this->post('/proposals', $this->formData($proposal, ['title' => "{$key} {$language}", 'language' => $language, 'template' => "starter:{$key}"]));
                $created = Proposal::firstWhere('title', "{$key} {$language}");

                $this->assertGreaterThan(1, $created->sections()->count());
                $this->assertSame($language === 'ar', (bool) preg_match('/\p{Arabic}/u', $created->intro_message));
                $this->assertSame(['Enter the prices first: every pricing item is 0.'], $created->sendingProblems());
            }
        }
    }

    public function test_templates_of_others_are_out_of_reach(): void
    {
        $proposal = $this->createProposal();
        $template = $proposal->workspace->templates()->create(['name' => 'Private', 'content' => ['sections' => [], 'items' => []]]);
        $mine = $this->createProposal();
        $this->actingAs($this->ownerOf($mine));

        $this->post('/proposals', $this->formData($mine, ['template' => "own:{$template->id}"]))->assertSessionHasErrors('template');
        $this->post('/proposals', $this->formData($mine, ['template' => 'starter:unknown']))->assertSessionHasErrors('template');
        $this->patch("/templates/{$template->id}", ['name' => 'X'])->assertForbidden();
        $this->delete("/templates/{$template->id}")->assertForbidden();
        $this->post("/proposals/{$proposal->id}/template")->assertForbidden();
        $this->post("/proposals/{$proposal->id}/duplicate")->assertForbidden();
        $this->get('/templates')->assertDontSee('Private');
    }
}
