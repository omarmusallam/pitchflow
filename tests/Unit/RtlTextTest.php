<?php

namespace Tests\Unit;

use App\Support\RtlText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RtlTextTest extends TestCase
{
    /** One unit per character makes line widths easy to follow. */
    private function lines(string $text, float $width = 1000): array
    {
        return array_column(RtlText::lines($text, $width, fn (string $piece) => 1.0), 'text');
    }

    public function test_letters_take_the_form_their_neighbours_require(): void
    {
        // Initial, medial and final heh, then an isolated one.
        $this->assertSame("\u{FEEB}\u{FEEC}\u{FEEA} \u{FEE9}", RtlText::shape('ههه ه'));
        // Alef and dal never join to the next letter.
        $this->assertSame("\u{FE8D}\u{FEA9}\u{FE8D}", RtlText::shape('ادا'));
    }

    public function test_lam_alef_becomes_one_character(): void
    {
        $this->assertSame("\u{FEFB}", RtlText::shape('لا'));
        $this->assertSame("\u{FEB3}\u{FEFC}\u{FEE1}", RtlText::shape('سلام'));
        $this->assertSame("\u{FEF7}", RtlText::shape('لأ'));
    }

    public function test_diacritics_do_not_break_joining_and_stay_on_their_letter(): void
    {
        $this->assertSame("\u{FE91}\u{064E}\u{FEE6}", RtlText::shape("ب\u{064E}ن"));
        $this->assertSame(["\u{FEE6}\u{064E}\u{FE91}"], $this->lines("ب\u{064E}ن"));
    }

    /**
     * Hebrew letters keep their shape, so the drawing order is easy to read:
     * the expected value is what the eye sees from left to right.
     */
    #[DataProvider('directions')]
    public function test_mixed_text_is_ordered_like_in_a_browser(string $text, string $drawn): void
    {
        $this->assertSame([$drawn], $this->lines($text));
    }

    public static function directions(): array
    {
        return [
            'right to left only' => ['אבג דה', 'הד גבא'],
            'latin word inside' => ['אב Laravel גד', 'דג Laravel בא'],
            'latin phrase inside' => ['אב REST API גד', 'דג REST API בא'],
            'number' => ['אב 1500 גד', 'דג 1500 בא'],
            'number with separators' => ['אב 1,500.75', '1,500.75 בא'],
            'price' => ['אב $500 גד', 'דג $500 בא'],
            'percent' => ['אב 50% גד', 'דג 50% בא'],
            'latin name with number' => ['אב Laravel 12 גד', 'דג Laravel 12 בא'],
            'brackets' => ['אב (גד)', '(דג) בא'],
            'brackets around latin' => ['אב (API) גד', 'דג (API) בא'],
            'brackets after latin' => ['אב Laravel (12)', 'Laravel (12) בא'],
            'final punctuation' => ['אב גד.', '.דג בא'],
            'latin sentence with a foreign word' => ['Hello אבג world', 'Hello גבא world'],
        ];
    }

    public function test_numbers_after_arabic_letters_are_read_from_right_to_left(): void
    {
        $words = fn (string $text) => RtlText::lines($text, 1000, fn () => 1.0)[0]['text'];

        $this->assertStringStartsWith('4-2 ', $words('من 2-4'));
        $this->assertStringStartsWith('%50 ', $words('نسبة 50%'));
        $this->assertStringStartsWith('1,500.75 ', $words('قيمة 1,500.75'));
        $this->assertStringStartsWith('15/01/2027 ', $words('تاريخ 15/01/2027'));
    }

    public function test_long_text_breaks_between_words_in_reading_order(): void
    {
        $this->assertSame(['דג בא', 'חז וה'], $this->lines('אב גד הו זח', 6));
    }

    public function test_a_word_wider_than_the_line_is_split(): void
    {
        $this->assertSame(['גבא', 'והד'], $this->lines('אבגדהו', 3));
    }

    public function test_line_breaks_and_empty_lines_are_kept(): void
    {
        $this->assertSame(['בא', '', 'דג'], $this->lines("אב\r\n\r\nגד"));
    }

    public function test_direction_comes_from_the_first_letter(): void
    {
        $this->assertTrue(RtlText::isRtl('1. مرحبا Laravel'));
        $this->assertFalse(RtlText::isRtl('Laravel مرحبا'));
        $this->assertFalse(RtlText::isRtl('123'));
        $this->assertFalse(RtlText::hasRtl(null));
    }
}
