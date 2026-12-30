<?php

namespace App\Support;

/**
 * Prepares Arabic text for renderers that have no right-to-left support.
 *
 * Dompdf draws characters strictly left to right and never joins Arabic
 * letters. This class joins the letters, breaks the text into lines and
 * then puts every line into the order in which it has to be drawn.
 *
 * Browsers do all of this on their own: use it for PDF output only.
 */
class RtlText
{
    private const LTR = 'L';

    private const RTL = 'R';

    private const NUMBER = 'N';

    private const NEUTRAL = 'O';

    /**
     * Contextual forms: [isolated, final, initial, medial].
     * Letters with two forms never join to the letter after them.
     */
    private const FORMS = [
        0x0621 => [0xFE80],
        0x0622 => [0xFE81, 0xFE82],
        0x0623 => [0xFE83, 0xFE84],
        0x0624 => [0xFE85, 0xFE86],
        0x0625 => [0xFE87, 0xFE88],
        0x0626 => [0xFE89, 0xFE8A, 0xFE8B, 0xFE8C],
        0x0627 => [0xFE8D, 0xFE8E],
        0x0628 => [0xFE8F, 0xFE90, 0xFE91, 0xFE92],
        0x0629 => [0xFE93, 0xFE94],
        0x062A => [0xFE95, 0xFE96, 0xFE97, 0xFE98],
        0x062B => [0xFE99, 0xFE9A, 0xFE9B, 0xFE9C],
        0x062C => [0xFE9D, 0xFE9E, 0xFE9F, 0xFEA0],
        0x062D => [0xFEA1, 0xFEA2, 0xFEA3, 0xFEA4],
        0x062E => [0xFEA5, 0xFEA6, 0xFEA7, 0xFEA8],
        0x062F => [0xFEA9, 0xFEAA],
        0x0630 => [0xFEAB, 0xFEAC],
        0x0631 => [0xFEAD, 0xFEAE],
        0x0632 => [0xFEAF, 0xFEB0],
        0x0633 => [0xFEB1, 0xFEB2, 0xFEB3, 0xFEB4],
        0x0634 => [0xFEB5, 0xFEB6, 0xFEB7, 0xFEB8],
        0x0635 => [0xFEB9, 0xFEBA, 0xFEBB, 0xFEBC],
        0x0636 => [0xFEBD, 0xFEBE, 0xFEBF, 0xFEC0],
        0x0637 => [0xFEC1, 0xFEC2, 0xFEC3, 0xFEC4],
        0x0638 => [0xFEC5, 0xFEC6, 0xFEC7, 0xFEC8],
        0x0639 => [0xFEC9, 0xFECA, 0xFECB, 0xFECC],
        0x063A => [0xFECD, 0xFECE, 0xFECF, 0xFED0],
        0x0640 => [0x0640, 0x0640, 0x0640, 0x0640],
        0x0641 => [0xFED1, 0xFED2, 0xFED3, 0xFED4],
        0x0642 => [0xFED5, 0xFED6, 0xFED7, 0xFED8],
        0x0643 => [0xFED9, 0xFEDA, 0xFEDB, 0xFEDC],
        0x0644 => [0xFEDD, 0xFEDE, 0xFEDF, 0xFEE0],
        0x0645 => [0xFEE1, 0xFEE2, 0xFEE3, 0xFEE4],
        0x0646 => [0xFEE5, 0xFEE6, 0xFEE7, 0xFEE8],
        0x0647 => [0xFEE9, 0xFEEA, 0xFEEB, 0xFEEC],
        0x0648 => [0xFEED, 0xFEEE],
        0x0649 => [0xFEEF, 0xFEF0],
        0x064A => [0xFEF1, 0xFEF2, 0xFEF3, 0xFEF4],
        0x067E => [0xFB56, 0xFB57, 0xFB58, 0xFB59],
        0x0686 => [0xFB7A, 0xFB7B, 0xFB7C, 0xFB7D],
        0x0698 => [0xFB8A, 0xFB8B],
        0x06A4 => [0xFB6A, 0xFB6B, 0xFB6C, 0xFB6D],
        0x06A9 => [0xFB8E, 0xFB8F, 0xFB90, 0xFB91],
        0x06AF => [0xFB92, 0xFB93, 0xFB94, 0xFB95],
        0x06CC => [0xFBFC, 0xFBFD, 0xFBFE, 0xFBFF],
    ];

    /** Lam followed by an alef is always drawn as one character: [isolated, final]. */
    private const LAM_ALEF = [
        0x0622 => [0xFEF5, 0xFEF6],
        0x0623 => [0xFEF7, 0xFEF8],
        0x0625 => [0xFEF9, 0xFEFA],
        0x0627 => [0xFEFB, 0xFEFC],
    ];

    private const MIRRORED = [
        '(' => ')', ')' => '(', '[' => ']', ']' => '[',
        '{' => '}', '}' => '{', '<' => '>', '>' => '<',
        '«' => '»', '»' => '«',
    ];

    public static function hasRtl(?string $text): bool
    {
        return $text !== null && preg_match('/[\p{Arabic}\p{Hebrew}]/u', $text) === 1;
    }

    /**
     * Direction of a paragraph, decided by its first letter.
     */
    public static function isRtl(string $text): bool
    {
        return preg_match('/\p{L}/u', $text, $match) === 1 && self::hasRtl($match[0]);
    }

    /**
     * Join Arabic letters by replacing them with their contextual forms.
     */
    public static function shape(string $text): string
    {
        return implode('', self::shapeClusters(self::clusters($text)));
    }

    /**
     * Split text into lines that are ready to be drawn from left to right.
     *
     * @param  callable(string): float  $measure  width of a piece of text
     * @return list<array{text: string, rtl: bool}>
     */
    public static function lines(string $text, float $maxWidth, callable $measure): array
    {
        $result = [];

        foreach (preg_split('/\R/u', $text) as $paragraph) {
            $rtl = self::isRtl($paragraph);
            $clusters = self::shapeClusters(self::clusters($paragraph));
            $levels = self::levels($clusters, $rtl);

            foreach (self::breakPoints($clusters, $maxWidth, $measure) as [$start, $length]) {
                $result[] = [
                    'text' => self::reorder(
                        array_slice($clusters, $start, $length),
                        array_slice($levels, $start, $length)
                    ),
                    'rtl' => $rtl,
                ];
            }
        }

        return $result;
    }

    /**
     * A cluster is one character together with the marks written on it.
     *
     * @return list<string>
     */
    private static function clusters(string $text): array
    {
        // Invisible direction marks have no glyph and would show up as boxes.
        $text = preg_replace('/[\x{200B}-\x{200F}\x{202A}-\x{202E}\x{2066}-\x{2069}\x{FEFF}]/u', '', $text);
        $text = str_replace("\t", ' ', $text);

        preg_match_all('/\P{M}\p{M}*|\p{M}+/u', $text, $matches);

        return $matches[0];
    }

    /**
     * @param  list<string>  $clusters
     * @return list<string>
     */
    private static function shapeClusters(array $clusters): array
    {
        $bases = array_map(fn (string $cluster) => mb_ord(mb_substr($cluster, 0, 1)), $clusters);
        $shaped = [];
        $count = count($clusters);

        for ($i = 0; $i < $count; $i++) {
            $forms = self::FORMS[$bases[$i]] ?? null;

            if ($forms === null) {
                $shaped[] = $clusters[$i];

                continue;
            }

            $marks = mb_substr($clusters[$i], 1);
            $joinsPrevious = count($forms) > 1 && $i > 0 && self::joinsNext($bases[$i - 1]);
            $next = $bases[$i + 1] ?? null;

            if ($bases[$i] === 0x0644 && isset(self::LAM_ALEF[$next])) {
                $shaped[] = mb_chr(self::LAM_ALEF[$next][$joinsPrevious ? 1 : 0])
                    .$marks.mb_substr($clusters[$i + 1], 1);
                $i++;

                continue;
            }

            $joinsNext = count($forms) === 4 && $next !== null && count(self::FORMS[$next] ?? []) > 1;

            $form = match (true) {
                $joinsPrevious && $joinsNext => 3,
                $joinsNext => 2,
                $joinsPrevious => 1,
                default => 0,
            };

            $shaped[] = mb_chr($forms[$form]).$marks;
        }

        return $shaped;
    }

    private static function joinsNext(int $codepoint): bool
    {
        return count(self::FORMS[$codepoint] ?? []) === 4;
    }

    /**
     * Embedding levels, a compact form of the Unicode bidirectional
     * algorithm: odd levels are drawn right to left, even levels are not.
     *
     * @param  list<string>  $clusters
     * @return list<int>
     */
    private static function levels(array $clusters, bool $rtl): array
    {
        $types = self::types($clusters);
        $base = $rtl ? self::RTL : self::LTR;
        $count = count($types);
        $strong = $base;

        // Numbers that follow Latin text belong to that text.
        foreach ($types as $i => $type) {
            if ($type === self::LTR || $type === self::RTL) {
                $strong = $type;
            } elseif ($type === self::NUMBER && $strong === self::LTR) {
                $types[$i] = self::LTR;
            }
        }

        $types = self::resolveBrackets($clusters, $types, $base);

        // Spaces and punctuation follow their surroundings when both sides agree.
        for ($i = 0; $i < $count; $i++) {
            if ($types[$i] !== self::NEUTRAL) {
                continue;
            }

            $end = $i;
            while ($end < $count && $types[$end] === self::NEUTRAL) {
                $end++;
            }

            $before = $i > 0 ? self::side($types[$i - 1]) : $base;
            $after = $end < $count ? self::side($types[$end]) : $base;
            $resolved = $before === $after ? $before : $base;

            for (; $i < $end; $i++) {
                $types[$i] = $resolved;
            }
            $i--;
        }

        return array_map(fn (string $type) => match ($type) {
            self::RTL => 1,
            self::NUMBER => 2,
            default => $rtl ? 2 : 0,
        }, $types);
    }

    /**
     * Both brackets of a pair get the same direction, so that "Laravel (12)"
     * stays together inside Arabic text.
     *
     * @param  list<string>  $clusters
     * @param  list<string>  $types
     * @return list<string>
     */
    private static function resolveBrackets(array $clusters, array $types, string $base): array
    {
        $closing = ['(' => ')', '[' => ']', '{' => '}'];
        $open = [];
        $pairs = [];

        foreach ($clusters as $i => $cluster) {
            if ($types[$i] !== self::NEUTRAL) {
                continue;
            }

            if (isset($closing[$cluster])) {
                $open[] = [$i, $closing[$cluster]];
            } elseif (in_array($cluster, $closing, true)) {
                for ($j = count($open) - 1; $j >= 0; $j--) {
                    if ($open[$j][1] === $cluster) {
                        $pairs[$open[$j][0]] = $i;
                        array_splice($open, $j);

                        break;
                    }
                }
            }
        }

        ksort($pairs);

        foreach ($pairs as $start => $end) {
            $inside = array_diff(array_slice($types, $start + 1, $end - $start - 1), [self::NEUTRAL]);

            if ($inside === []) {
                continue;
            }

            $direction = $base;

            if (! in_array($base, array_map(self::side(...), $inside), true)) {
                $before = array_diff(array_slice($types, 0, $start), [self::NEUTRAL]);
                $direction = $before === [] ? $base : self::side(end($before));
            }

            $types[$start] = $types[$end] = $direction;
        }

        return $types;
    }

    private static function side(string $type): string
    {
        return $type === self::LTR ? self::LTR : self::RTL;
    }

    /**
     * @param  list<string>  $clusters
     * @return list<string>
     */
    private static function types(array $clusters): array
    {
        $types = array_map(fn (string $cluster) => match (true) {
            preg_match('/^\p{Nd}/u', $cluster) === 1 => self::NUMBER,
            preg_match('/^(?=\p{L})[\p{Arabic}\p{Hebrew}ـ]/u', $cluster) === 1 => self::RTL,
            preg_match('/^\p{L}/u', $cluster) === 1 => self::LTR,
            default => self::NEUTRAL,
        }, $clusters);

        // Numbers after an Arabic letter follow stricter rules than others:
        // "2-4" and "50%" are then read from right to left, part by part.
        $afterArabic = [];
        $arabic = false;
        foreach ($clusters as $i => $cluster) {
            if ($types[$i] === self::RTL || $types[$i] === self::LTR) {
                $arabic = preg_match('/^[\p{Arabic}ـ]/u', $cluster) === 1;
            }
            $afterArabic[$i] = $arabic;
        }

        // Separators inside a number, such as 1,500.00 or 12/05/2027.
        for ($i = 1; $i < count($types) - 1; $i++) {
            if ($types[$i] === self::NEUTRAL
                && $types[$i - 1] === self::NUMBER
                && $types[$i + 1] === self::NUMBER
                && preg_match($afterArabic[$i] ? '/^[.,:\/٫٬]/u' : '/^[.,:\/٫٬+-]/u', $clusters[$i]) === 1) {
                $types[$i] = self::NUMBER;
            }
        }

        // Signs attached to a number, such as $500 or 50%.
        foreach ($clusters as $i => $cluster) {
            if ($types[$i] === self::NEUTRAL
                && ! $afterArabic[$i]
                && preg_match('/^[\p{Sc}%٪#°]/u', $cluster) === 1
                && (($types[$i - 1] ?? null) === self::NUMBER || ($types[$i + 1] ?? null) === self::NUMBER)) {
                $types[$i] = self::NUMBER;
            }
        }

        return $types;
    }

    /**
     * @param  list<string>  $clusters
     * @param  callable(string): float  $measure
     * @return list<array{int, int}> start and length of every line
     */
    private static function breakPoints(array $clusters, float $maxWidth, callable $measure): array
    {
        $lines = [];
        $start = 0;
        $count = count($clusters);

        while ($start < $count) {
            $width = 0.0;
            $lastSpace = null;
            $end = $start;

            while ($end < $count) {
                $width += $measure($clusters[$end]);

                if ($clusters[$end] === ' ') {
                    $lastSpace = $end;
                } elseif ($width > $maxWidth && $end > $start) {
                    break;
                }

                $end++;
            }

            if ($end < $count && $lastSpace !== null && $lastSpace > $start) {
                $end = $lastSpace;
            }

            $length = $end - $start;
            while ($length > 0 && $clusters[$start + $length - 1] === ' ') {
                $length--;
            }

            $lines[] = [$start, $length];

            $start = $end;
            while ($start < $count && $clusters[$start] === ' ') {
                $start++;
            }
        }

        return $lines ?: [[0, 0]];
    }

    /**
     * @param  list<string>  $clusters
     * @param  list<int>  $levels
     */
    private static function reorder(array $clusters, array $levels): string
    {
        foreach ($clusters as $i => $cluster) {
            if ($levels[$i] % 2 === 1) {
                // Marks have no width of their own, so they are drawn before
                // their letter to land on top of it instead of beside it.
                $base = mb_substr($cluster, 0, 1);
                $clusters[$i] = mb_substr($cluster, 1).(self::MIRRORED[$base] ?? $base);
            }
        }

        for ($level = $levels ? max($levels) : 0; $level > 0; $level--) {
            for ($i = 0, $count = count($clusters); $i < $count; $i++) {
                if ($levels[$i] < $level) {
                    continue;
                }

                $end = $i;
                while ($end < $count && $levels[$end] >= $level) {
                    $end++;
                }

                array_splice($clusters, $i, $end - $i, array_reverse(array_slice($clusters, $i, $end - $i)));
                array_splice($levels, $i, $end - $i, array_reverse(array_slice($levels, $i, $end - $i)));
                $i = $end;
            }
        }

        return implode('', $clusters);
    }
}
