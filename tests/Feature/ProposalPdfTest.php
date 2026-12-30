<?php

namespace Tests\Feature;

use App\Models\Proposal;
use App\Support\PdfText;
use App\Support\RtlText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesProposals;
use Tests\TestCase;

class ProposalPdfTest extends TestCase
{
    use CreatesProposals, RefreshDatabase;

    private function html(Proposal $proposal): string
    {
        return view('proposals.pdf', [
            'proposal' => $proposal,
            'pdfText' => new PdfText(app('dompdf')->getFontMetrics()),
        ])->render();
    }

    public function test_the_owner_can_view_and_download_an_arabic_pdf(): void
    {
        $proposal = $this->createProposal(['title' => 'عرض سعر لمتجر إلكتروني', 'intro_message' => "مرحبا\n\nشكرا لكم"]);
        $this->actingAs($this->ownerOf($proposal));

        foreach (['pdf', 'pdf/view'] as $page) {
            $response = $this->get("/proposals/{$proposal->id}/{$page}")
                ->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $response->getContent());
        }
    }

    public function test_arabic_is_joined_and_ordered_for_drawing(): void
    {
        $html = $this->html($this->createProposal(['title' => 'عرض سعر']));

        $this->assertStringContainsString(RtlText::lines('عرض سعر', 1000, fn () => 1.0)[0]['text'], $html);
    }

    public function test_internal_notes_are_not_in_the_pdf(): void
    {
        $this->assertStringNotContainsString('SECRET', $this->html($this->createProposal(['notes' => 'SECRET'])));
    }

    public function test_the_pdf_shows_the_brand_only_when_enabled(): void
    {
        $proposal = $this->createProposal();
        $proposal->workspace->update(['brand_name' => 'Bright Studio', 'company_email' => 'hello@bright.test']);
        $this->assertStringContainsString('Bright Studio', $this->html($proposal));
        $this->assertStringContainsString('hello@bright.test', $this->html($proposal));

        $proposal->workspace->update(['show_branding_on_pdf' => false]);
        $this->assertStringNotContainsString('Bright Studio', $this->html($proposal));
    }

    public function test_user_text_is_escaped_in_every_language(): void
    {
        $html = $this->html($this->createProposal([
            'title' => '<script>alert(1)</script>', 'intro_message' => 'مرحبا <script>alert(2)</script>',
        ]));

        $this->assertStringNotContainsString('<script>', $html);
    }
}
