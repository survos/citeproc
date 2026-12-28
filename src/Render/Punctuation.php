<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

/**
 * Joining rendered (HTML) fragments: collapse duplicated punctuation and spaces at the seam,
 * looking through markup tags, and move periods/commas inside closing quotes where the locale asks.
 */
final class Punctuation
{
    /** right-hand mark => left-hand marks that absorb it ("ed." + "." → "ed.") */
    private const array DROP_RIGHT = [
        ':' => ':;!?', '.' => ':.;!?', ';' => ';', '!' => '!', '?' => '?', ',' => ',',
    ];
    /** right-hand mark => left-hand marks it replaces ("title:" + "?" → "title?") */
    private const array DROP_LEFT = ['!' => ':;', '?' => ':;'];

    public static function join(string $left, string $right, bool $punctuationInQuote = false): string
    {
        if ('' === $left || '' === $right) {
            return $left.$right;
        }
        [$lPos, $lChar] = self::lastVisible($left);
        [$rPos, $rChar] = self::firstVisible($right);
        if (null === $lChar || null === $rChar) {
            return $left.$right;
        }

        // spaces: never double
        if (' ' === $lChar && ' ' === $rChar) {
            return $left.self::removeAt($right, $rPos, 1);
        }

        if (str_contains('.,;:!?', $rChar)) {
            // collisions, as tabulated by the test suite's punctuation_FullMontyField
            if (str_contains(self::DROP_RIGHT[$rChar], $lChar)) {
                return $left.self::removeAt($right, $rPos, 1);
            }
            if (str_contains(self::DROP_LEFT[$rChar] ?? '', $lChar)) {
                return self::removeAt($left, $lPos, 1).$right;
            }
            // punctuation-in-quote: “Title”. → “Title.”
            if ($punctuationInQuote && ('.' === $rChar || ',' === $rChar) && str_contains('”’', $lChar)) {
                [, $innerChar] = self::lastVisible(substr($left, 0, $lPos));
                $right = self::removeAt($right, $rPos, 1);
                if (null !== $innerChar && str_contains('.!?', $innerChar)) {
                    return $left.$right;
                }

                return substr($left, 0, $lPos).$rChar.substr($left, $lPos).$right;
            }
        }

        return $left.$right;
    }

    /** @return array{int, ?string} byte position and the last visible character (outside tags) */
    private static function lastVisible(string $s): array
    {
        $i = strlen($s);
        while ($i > 0) {
            if ('>' === $s[$i - 1] && ($open = strrpos($s, '<', $i - strlen($s) - 1)) !== false && preg_match('/^<\/?[a-z][^<>]*>$/', substr($s, $open, $i - $open))) {
                $i = $open;
                continue;
            }
            // multibyte character ending at $i
            $j = $i - 1;
            while ($j > 0 && (ord($s[$j]) & 0xC0) === 0x80) {
                --$j;
            }

            return [$j, substr($s, $j, $i - $j)];
        }

        return [0, null];
    }

    /** @return array{int, ?string} */
    private static function firstVisible(string $s): array
    {
        $i = 0;
        $n = strlen($s);
        while ($i < $n) {
            if ('<' === $s[$i] && preg_match('/^<\/?[a-z][^<>]*>/', substr($s, $i), $m)) {
                $i += strlen($m[0]);
                continue;
            }
            $len = 1;
            $c = ord($s[$i]);
            if ($c >= 0xF0) {
                $len = 4;
            } elseif ($c >= 0xE0) {
                $len = 3;
            } elseif ($c >= 0xC0) {
                $len = 2;
            }

            return [$i, substr($s, $i, $len)];
        }

        return [0, null];
    }

    private static function removeAt(string $s, int $pos, int $len): string
    {
        return substr($s, 0, $pos).substr($s, $pos + $len);
    }
}
