<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Style\Enum\TextCase;

/** CSL 1.0.2 §Text-case, applied across an Out tree as if it were one string. */
final class TextCaser
{
    /** CSL 1.0.2 title-case stop words */
    private const array STOP_WORDS = [
        'a', 'an', 'and', 'as', 'at', 'but', 'by', 'down', 'for', 'from', 'in', 'into', 'nor', 'of', 'on',
        'onto', 'or', 'over', 'so', 'the', 'till', 'to', 'up', 'via', 'with', 'yet',
    ];

    public static function apply(Out $out, TextCase $case, bool $english = true): Out
    {
        return match ($case) {
            TextCase::LOWERCASE => $out->mapStrings(static fn (string $s) => mb_strtolower($s)),
            TextCase::UPPERCASE => $out->mapStrings(static fn (string $s) => mb_strtoupper($s)),
            TextCase::CAPITALIZE_ALL => $out->mapStrings(self::capitalizeAll(...)),
            TextCase::CAPITALIZE_FIRST => self::first($out, self::ucfirst(...)),
            TextCase::SENTENCE => self::sentence($out),
            TextCase::TITLE => $english ? self::title($out) : $out,
        };
    }

    public static function applyString(string $s, TextCase $case, bool $english = true): string
    {
        return self::apply(new Out([$s]), $case, $english)->parts[0];
    }

    public static function ucfirst(string $s): string
    {
        return preg_replace_callback('/^(\P{L}*)(\p{L})/u', static fn ($m) => $m[1] . mb_strtoupper($m[2]), $s) ?? $s;
    }

    private static function capitalizeAll(string $s): string
    {
        return preg_replace_callback('/(^|[\s\-–—\/"“‘(\[])(\p{Ll})/u', static fn ($m) => $m[1] . mb_strtoupper($m[2]), $s) ?? $s;
    }

    /** Apply $fn to the first non-empty string of the tree only. */
    private static function first(Out $out, callable $fn): Out
    {
        $done = false;
        return $out->mapStrings(static function (string $s) use (&$done, $fn) {
            if ($done || trim($s) === '') {
                return $s;
            }
            $done = true;
            return $fn($s);
        });
    }

    private static function sentence(Out $out): Out
    {
        $upper = self::isAllUpper($out->plain());
        $out = $upper ? $out->mapStrings(static fn ($s) => mb_strtolower($s)) : $out;
        return self::first($out, self::ucfirst(...));
    }

    /** Lowercase words are capitalized, except stop words inside the string; words with capitals are untouched. */
    private static function title(Out $out): Out
    {
        $start = true; // first word, or first after a colon, "?" or "!"

        return $out->mapStrings(static function (string $s) use (&$start) {
            $tokens = preg_split('/(\s+)/u', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
            foreach ($tokens as $i => $word) {
                if (trim($word) === '') {
                    continue;
                }
                $bare = trim($word, "\"'()[].,;:!?");
                if ($word === mb_strtolower($word) && ($start || !in_array($bare, self::STOP_WORDS, true))) {
                    $tokens[$i] = preg_replace_callback(
                        '/(^[^\p{L}\p{N}]*|\p{L}[\-\/])(\p{Ll})/u',
                        static fn ($m) => $m[1] . mb_strtoupper($m[2]),
                        $word,
                    ) ?? $word;
                }
                $start = preg_match('/[:?!]$/u', $word) === 1;
            }
            return implode('', $tokens);
        });
    }

    private static function isAllUpper(string $s): bool
    {
        return preg_match('/\p{Lu}/u', $s) === 1 && preg_match('/\p{Ll}/u', $s) === 0;
    }
}
