<?php

namespace App\Support;

use Dompdf\FontMetrics;
use Illuminate\Support\HtmlString;

/**
 * Prints user text inside a Dompdf template, whatever its language.
 */
class PdfText
{
    private const FONT = 'DejaVu Sans';

    /** Dompdf measures in points and the template is written in 96 dpi pixels. */
    private const POINTS_PER_PIXEL = 0.75;

    public function __construct(private readonly FontMetrics $metrics) {}

    /**
     * @param  float  $width  width of the box in pixels
     * @param  float  $size  font size in pixels
     * @param  string|null  $align  follows the direction of each line when empty
     */
    public function render(?string $text, float $width, float $size, bool $bold = false, ?string $align = null): HtmlString
    {
        $text = (string) $text;

        if (! RtlText::hasRtl($text)) {
            return new HtmlString(e($text));
        }

        $font = $this->metrics->getFont(self::FONT, $bold ? 'bold' : 'normal');
        $widths = [];
        $measure = function (string $piece) use (&$widths, $font, $size): float {
            return $widths[$piece] ??= $this->metrics->getTextWidth($piece, $font, $size * self::POINTS_PER_PIXEL);
        };

        $html = '';
        foreach (RtlText::lines($text, $width * self::POINTS_PER_PIXEL, $measure) as $line) {
            $html .= sprintf(
                '<div style="white-space: nowrap; text-align: %s;">%s</div>',
                $align ?? ($line['rtl'] ? 'right' : 'left'),
                $line['text'] === '' ? '&nbsp;' : e($line['text'])
            );
        }

        return new HtmlString($html);
    }
}
