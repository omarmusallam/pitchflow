<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

class AssistantTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private array $form;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        Sleep::fake();
        config(['services.assistant.key' => 'test-key', 'services.assistant.model' => 'test-model', 'services.assistant.url' => 'https://ai.test/v1/']);

        $this->user = User::factory()->create();
        $client = $this->user->workspace()->first()->clients()->create(['name' => 'Sara']);
        $this->form = [
            'client_id' => $client->id, 'language' => 'ar', 'currency' => 'SAR',
            'brief' => 'We need an online store with payments and an admin panel.',
        ];
    }

    private function fakeAnswer(mixed $content): void
    {
        Http::fake(['ai.test/*' => Http::response(['choices' => [['message' => ['content' => is_string($content) ? $content : json_encode($content)]]]])]);
    }

    private function draft(array $changes = []): array
    {
        return $changes + [
            'title' => 'متجر إلكتروني',
            'intro_message' => 'شكرًا لكم.',
            'sections' => [['type' => 'scope', 'title' => 'نطاق العمل', 'content' => '- متجر']],
            'items' => [['name' => 'التطوير', 'description' => 'المتجر', 'quantity' => 1.5, 'unit_price' => 200]],
            'questions' => ['ما بوابة الدفع المطلوبة؟'],
        ];
    }

    public function test_a_client_request_becomes_a_private_draft(): void
    {
        $this->fakeAnswer($this->draft());

        $response = $this->actingAs($this->user)->post('/proposals/assistant', $this->form);

        $proposal = Proposal::with(['sections', 'items'])->sole();
        $response->assertRedirect(route('proposals.show', $proposal));
        $this->assertSame(['draft', 'ar', 'SAR', '300.00'], [$proposal->status, $proposal->language, $proposal->currency, $proposal->total]);
        $this->assertSame('نطاق العمل', $proposal->sections->sole()->title);
        $this->assertStringContainsString('ما بوابة الدفع المطلوبة؟', $proposal->notes);

        Http::assertSent(fn (Request $request) => $request->url() === 'https://ai.test/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer test-key')
            && $request['model'] === 'test-model'
            && str_contains($request['messages'][0]['content'], 'Modern Standard Arabic')
            && str_contains($request['messages'][1]['content'], 'online store'));
    }

    public function test_an_answer_in_a_code_block_is_understood(): void
    {
        $this->fakeAnswer("Here you go:\n```json\n".json_encode($this->draft())."\n```");

        $this->actingAs($this->user)->post('/proposals/assistant', $this->form)->assertSessionHas('success');

        $this->assertSame(1, Proposal::count());
    }

    public function test_strange_values_are_cleaned(): void
    {
        $this->fakeAnswer($this->draft([
            'title' => str_repeat('t', 400),
            'sections' => [['type' => 'hack', 'title' => 'A', 'content' => '<script>alert(1)</script>'], 'text', ['title' => 'No content']],
            'items' => [['name' => 'A', 'quantity' => -5, 'unit_price' => 'free'], ['name' => ['x']], ['name' => 'B', 'quantity' => 9999, 'unit_price' => 999999]],
            'questions' => [['nested'], 5],
        ]));

        $this->actingAs($this->user)->post('/proposals/assistant', $this->form);

        $proposal = Proposal::with(['sections', 'items'])->sole();
        $this->assertSame(255, mb_strlen($proposal->title));
        $this->assertSame('custom', $proposal->sections->sole()->type);
        $this->assertSame(['1.00', '0.00'], [$proposal->items->sole()->quantity, $proposal->items->sole()->unit_price]);
        $this->get("/proposals/{$proposal->id}")->assertOk()->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_failures_keep_the_text_and_create_nothing(): void
    {
        foreach (['no json at all', $this->draft(['sections' => []]), $this->draft(['title' => ''])] as $answer) {
            Http::swap(new Factory);
            cache()->flush();
            $this->fakeAnswer($answer);

            $this->actingAs($this->user)->from('/proposals/assistant')->post('/proposals/assistant', $this->form)
                ->assertRedirect('/proposals/assistant')->assertSessionHas('error')->assertSessionHasInput('brief');
        }

        Http::swap(new Factory);
        cache()->flush();
        Http::fake(['ai.test/*' => Http::response('busy', 503)]);
        $this->post('/proposals/assistant', $this->form)->assertSessionHas('error');
        Http::assertSentCount(2);

        $this->assertSame(0, Proposal::count());
    }

    public function test_it_stays_off_without_a_key(): void
    {
        config(['services.assistant.key' => null]);
        Http::fake();

        $this->actingAs($this->user)->get('/proposals/assistant')->assertOk()->assertSee('not set up on this installation');
        $this->post('/proposals/assistant', $this->form)->assertSessionHas('error');

        Http::assertNothingSent();
    }

    public function test_input_is_checked_before_anything_is_sent(): void
    {
        Http::fake();
        $foreign = User::factory()->create()->workspace()->first()->clients()->create(['name' => 'X']);

        $this->actingAs($this->user)
            ->post('/proposals/assistant', ['client_id' => $foreign->id, 'brief' => 'short'] + $this->form)
            ->assertSessionHasErrors(['client_id', 'brief']);

        Http::assertNothingSent();
    }

    public function test_use_is_limited(): void
    {
        config(['services.assistant.daily_limit' => 2]);
        $this->fakeAnswer($this->draft());
        $this->actingAs($this->user);

        $this->post('/proposals/assistant', $this->form);
        $this->post('/proposals/assistant', $this->form);
        $this->post('/proposals/assistant', $this->form)->assertSessionHas('error', 'You reached the limit of the assistant. Please try again later.');

        $this->assertSame(2, Proposal::count());
    }
}
