<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Style\Enum\PageRangeFormat;

final class Numbers
{
    /** CSL 1.0.2 §is-numeric: digits, optionally with letter affixes, joined by "-", "–", "&", "," or "and". */
    public static function isNumeric(string $v): bool
    {
        $num = '[a-zA-Z]*\d+[a-zA-Z]*';
        return preg_match("/^\s*$num(?:\s*(?:[-–&,]|and)\s*$num)*\s*$/u", $v) === 1;
    }

    /** A value is plural when it holds more than one number ("1-3", "2 & 5") or, for counts, a number > 1. */
    public static function isPlural(string $v, bool $count = false): bool
    {
        if ($count) {
            return is_numeric(trim($v)) && (int) $v > 1;
        }
        // two or more numeric pieces (digits or roman numerals) separated by - – & , or a word ("and", "et")
        $v = str_replace('\\-', "\x00", $v);
        $pieces = preg_split('/\s*(?:[-–&,]|\s\p{L}+\s)+\s*/u', trim($v), -1, PREG_SPLIT_NO_EMPTY);
        $isNumber = static fn (string $p) => preg_match('/^[a-zA-Z]*\d+[a-zA-Z]*$|^[ivxlcdm]+$/i', $p) === 1;
        return count($pieces) >= 2 && $isNumber($pieces[0]) && $isNumber($pieces[1]);
    }

    public static function roman(int $n): string
    {
        if ($n <= 0 || $n >= 4000) {
            return (string) $n;
        }
        $map = ['m' => 1000, 'cm' => 900, 'd' => 500, 'cd' => 400, 'c' => 100, 'xc' => 90, 'l' => 50, 'xl' => 40, 'x' => 10, 'ix' => 9, 'v' => 5, 'iv' => 4, 'i' => 1];
        $out = '';
        foreach ($map as $r => $v) {
            while ($n >= $v) {
                $out .= $r;
                $n -= $v;
            }
        }
        return $out;
    }

    /** Reformat every "N-M" range in a page value (CSL 1.0.2 Appendix V). */
    public static function pageRange(string $value, ?PageRangeFormat $format, string $delimiter = '–'): string
    {
        // "\-" is an escaped, literal hyphen
        $value = str_replace('\\-', "\x00", $value);
        $value = preg_replace_callback(
            '/(?<![\w\x00])([a-zA-Z]*)(\d+)\s*(?:-+|–)\s*\1(\d+)(?![\w\x00])/u',
            static function ($m) use ($format, $delimiter) {
                [$all, $prefix, $a, $b] = $m;
                if ($format === null) {
                    return $prefix . $a . $delimiter . $prefix . $b;
                }
                $collapsed = self::collapse($a, $b, $format);
                return $collapsed === null ? $all : $prefix . $a . $delimiter . $prefix . $collapsed;
            },
            $value,
        ) ?? $value;
        // roman numeral ranges
        $value = preg_replace('/\b([ivxlcdm]+)\s*(?:-+|–)\s*([ivxlcdm]+)\b/i', '$1' . $delimiter . '$2', $value) ?? $value;
        return str_replace("\x00", '-', $value);
    }

    /** @return string|null null when the range is not ascending (left as written) */
    private static function collapse(string $a, string $b, PageRangeFormat $format): ?string
    {
        // expand abbreviated second numbers first: 321-8 → 321-328
        if (strlen($b) < strlen($a)) {
            $b = substr($a, 0, strlen($a) - strlen($b)) . $b;
        }
        if ((int) $b <= (int) $a) {
            return null;
        }
        if (strlen($a) !== strlen($b)) {
            return $b;
        }
        $minimal = static function (string $a, string $b, int $keep): string {
            $i = 0;
            while ($i < strlen($a) - 1 && $a[$i] === $b[$i]) {
                $i++;
            }
            $tail = substr($b, $i);
            if (strlen($tail) < $keep && strlen($b) >= $keep) {
                $tail = substr($b, -$keep);
            }
            return $tail;
        };

        return match ($format) {
            PageRangeFormat::EXPANDED => $b,
            PageRangeFormat::MINIMAL => $minimal($a, $b, 1),
            PageRangeFormat::MINIMAL_TWO => $minimal($a, $b, 2),
            PageRangeFormat::CHICAGO, PageRangeFormat::CHICAGO_15 => self::chicago15($a, $b, $minimal),
            PageRangeFormat::CHICAGO_16 => self::chicago16($a, $b, $minimal),
        };
    }

    private static function chicago15(string $a, string $b, \Closure $minimal): string
    {
        $n = (int) $a;
        if ($n < 100 || $n % 100 === 0) {
            return $b;
        }
        if ($n % 100 < 10) {
            return $minimal($a, $b, 1);
        }
        if (strlen($a) === 4) {
            $m = $minimal($a, $b, 2);
            return strlen($m) >= 3 ? $b : $m;
        }
        return $minimal($a, $b, 2);
    }

    private static function chicago16(string $a, string $b, \Closure $minimal): string
    {
        $n = (int) $a;
        if ($n < 100 || $n % 100 === 0) {
            return $b;
        }
        if ($n % 100 < 10) {
            return $minimal($a, $b, 1);
        }
        return $minimal($a, $b, 2);
    }
}
