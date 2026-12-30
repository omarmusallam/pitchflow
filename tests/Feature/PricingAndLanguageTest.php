<?php

namespace Tests\Feature;

use App\Mail\ProposalMail;
use App\Models\Proposal;
use App\Support\Money;
use App\Support\PdfText;
use App\Support\RtlText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class PricingAndLanguageTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    public function test_tax_is_added_after_the_discount(): void
    {
        $proposal = $this->createProposal(['status' => 'draft']);
        $this->actingAs($this->ownerOf($proposal));

        $this->put("/proposals/{$proposal->id}", $this->formData($proposal, ['discount' => 100, 'tax_rate' => 15, 'currency' => 'SAR']))->assertSessionHasNoErrors();
        $this->post("/proposals/{$proposal->id}/items", ['name' => 'Hours', 'quantity' => 1.5, 'unit_price' => 33.33])->assertSessionHasNoErrors();

        // 1500 + 50.00 - 100 = 1450, and 15% of it is 217.50.
        $proposal->refresh();
        $this->assertSame(['1550.00', '217.50', '1667.50'], [$proposal->subtotal, $proposal->tax_total, $proposal->total]);
        $this->get("/proposals/{$proposal->id}")->assertSee('SAR 1,667.50')->assertSee('1.5');
    }

    public function test_changing_the_tax_or_currency_makes_an_open_page_outdated(): void
    {
        $proposal = $this->createProposal();
        $before = $proposal->contentFingerprint();

        foreach (['tax_rate' => 5, 'currency' => 'EUR'] as $field => $value) {
            $this->assertNotSame($before, tap($proposal->fresh())->update([$field => $value])->contentFingerprint());
        }
    }

    public function test_currencies_are_never_added_up(): void
    {
        $this->assertSame('$10.00 + SAR 5.00', Money::formatTotals(['SAR' => 5, 'USD' => 10, 'EUR' => 0], 'USD'));
        $this->assertSame('€0.00', Money::formatTotals([], 'EUR'));

        $proposal = $this->createProposal(['status' => 'accepted', 'decided_at' => now()]);
        $this->createProposal(['status' => 'accepted', 'decided_at' => now(), 'currency' => 'SAR'], $this->ownerOf($proposal));
        $this->actingAs($this->ownerOf($proposal));

        foreach (['/dashboard', '/proposals'] as $page) {
            $this->get($page)->assertSee('$1,500.00 + SAR 1,500.00')->assertViewHas('acceptedCount', 2)->assertDontSee('2.00');
        }
    }

    public function test_revenue_counts_in_the_month_of_the_decision(): void
    {
        $this->travelTo(now()->startOfMonth()->addDays(10));
        $proposal = $this->createProposal(['status' => 'accepted', 'decided_at' => now()]);
        Proposal::whereKey($proposal->id)->update(['created_at' => now()->subMonths(2)]);
        $this->createProposal(['status' => 'accepted', 'decided_at' => now()->subMonth()], $this->ownerOf($proposal));

        $this->actingAs($this->ownerOf($proposal))->get('/dashboard')
            ->assertViewHas('thisMonthRevenue', '$1,500.00')
            ->assertViewHas('thisMonthProposalCount', 1)
            ->assertViewHas('monthlyProposalSeries', fn ($series) => $series->pluck('revenue')->all() === [0.0, 0.0, 0.0, 0.0, 1500.0, 1500.0]);
    }

    public function test_the_dashboard_does_not_slow_down_with_more_proposals(): void
    {
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));
        $count = function () {
            \DB::flushQueryLog();
            \DB::enableQueryLog();
            $this->get('/dashboard')->assertOk();

            return count(\DB::getQueryLog());
        };

        $count(); // The first visit creates the platform settings.
        $before = $count();
        for ($i = 0; $i < 10; $i++) {
            $this->createProposal([], $this->ownerOf($proposal));
        }

        $this->assertSame($before, $count());
    }

    public function test_the_client_reads_everything_in_arabic(): void
    {
        $proposal = $this->createProposal(['language' => 'ar', 'currency' => 'SAR', 'valid_until' => now()->addDays(5)]);
        $url = "/p/{$proposal->public_token}";

        $this->get($url)->assertOk()
            ->assertSee('dir="rtl"', false)->assertSee('قبول العرض')->assertSee('SAR 1,500.00')
            ->assertDontSee('Accept Proposal')->assertDontSee('Subtotal')->assertDontSee('client.');

        $this->post("{$url}/accept", ['version' => $proposal->contentFingerprint()])
            ->assertSessionHasErrors(['name' => 'يرجى كتابة الاسم الكامل.']);
        $this->answer($proposal, 'accept')->assertSessionHas('public_success', 'شكرًا لكم. تم تسجيل موافقتكم.');
        $this->get($url)->assertSee('وافق عليه Sara Ali');
    }

    public function test_the_arabic_email_is_complete(): void
    {
        $mail = new ProposalMail($this->createProposal(['language' => 'ar']), 'x', 'مرحبا');

        $mail->assertSeeInHtml('dir="rtl"', false);
        $mail->assertSeeInHtml('عرض التفاصيل');
    }

    public function test_the_pdf_uses_the_language_of_the_client_and_restores_the_locale(): void
    {
        $proposal = $this->createProposal(['language' => 'ar', 'tax_rate' => 15]);
        $drawn = RtlText::lines('المجموع الفرعي', 1000, fn () => 1.0)[0]['text'];

        $html = $proposal->inClientLanguage(fn () => view('proposals.pdf', [
            'proposal' => $proposal, 'pdfText' => new PdfText(app('dompdf')->getFontMetrics()),
        ])->render());

        $this->assertStringContainsString($drawn, $html);
        $this->assertStringNotContainsString('Subtotal', $html);
        $this->assertSame('en', app()->getLocale());
    }

    public function test_both_languages_have_the_same_texts(): void
    {
        $keys = fn (string $language) => array_keys(Arr::dot(require lang_path("{$language}/client.php")));

        $this->assertSame($keys('en'), $keys('ar'));
    }

    public function test_the_answer_records_who_decided_and_why(): void
    {
        $proposal = $this->createProposal();
        $this->post("/p/{$proposal->public_token}/reject", ['version' => $proposal->contentFingerprint(), 'reason' => 'Over our budget']);

        $proposal->refresh();
        $this->assertSame('Over our budget', $proposal->decision_note);
        $this->assertTrue($proposal->decided_at->isToday());
        $this->actingAs($this->ownerOf($proposal))->get("/proposals/{$proposal->id}")->assertSee('Over our budget');

        $this->post("/proposals/{$proposal->id}/reopen");
        $this->assertNull($proposal->fresh()->decided_at);
        $this->assertNull($proposal->fresh()->decision_note);
        $this->assertDatabaseHas('proposal_activities', ['description' => 'The client rejected this proposal from the public page. Reason: Over our budget']);
    }

    public function test_a_logo_can_be_uploaded_replaced_and_removed(): void
    {
        Storage::fake('public');
        $proposal = $this->createProposal();
        $this->actingAs($this->ownerOf($proposal));
        $data = ['name' => 'Studio', 'default_validity_days' => 7, 'default_currency' => 'USD', 'default_language' => 'en', 'default_tax_rate' => 0, 'show_branding_on_public_pages' => 1];

        $this->patch('/workspace-settings', $data + ['logo' => UploadedFile::fake()->image('logo.png', 300, 100)])->assertSessionHasNoErrors();
        $first = $proposal->workspace->fresh()->logo_path;
        Storage::disk('public')->assertExists($first);
        $this->get("/p/{$proposal->public_token}")->assertSee($first);
        $this->assertStringStartsWith('data:image/png;base64,', $proposal->workspace->fresh()->logoDataUri());

        $this->patch('/workspace-settings', $data + ['logo' => UploadedFile::fake()->image('new.jpg', 300, 100)]);
        Storage::disk('public')->assertMissing($first);

        $this->patch('/workspace-settings', $data + ['remove_logo' => 1]);
        $this->assertNull($proposal->workspace->fresh()->logo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->patch('/workspace-settings', $data + ['logo' => UploadedFile::fake()->create('logo.svg', 5, 'image/svg+xml')])->assertSessionHasErrors('logo');
    }
}
