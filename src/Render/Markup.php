<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Style\Enum\FontStyle;
use Survos\CiteProc\Style\Enum\FontVariant;
use Survos\CiteProc\Style\Enum\FontWeight;
use Survos\CiteProc\Style\Enum\VerticalAlign;
use Survos\CiteProc\Style\Formatting;

/**
 * The rich-text subset allowed inside CSL-JSON string fields (CSL 1.0.2 Appendix VI / 1.1 draft
 * csl-rich-text): <i>, <b>, <sup>, <sub>, <span style="font-variant:small-caps;">,
 * <span class="nocase">. Everything else is literal text.
 */
final class Markup
{
    private const string TAG = '~<(/?)(i|b|sup|sub|sc|span|q)(\s+(?:class|style)="[^"]*")?\s*>~';

    public static function parse(string $value): Out
    {
        // typographic apostrophe, as citeproc-js does: Shun'ichi → Shun’ichi
        $value = preg_replace("/(\\p{L})'(\\p{L})/u", '$1’$2', $value) ?? $value;
        if (!str_contains($value, '<') && !str_contains($value, '"') && !str_contains($value, "'")) {
            return new Out([$value]);
        }
        $value = self::quotesToTags($value);
        $root = new Out([]);
        $stack = [$root];
        $offset = 0;
        preg_match_all(self::TAG, $value, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($matches as $m) {
            $pos = $m[0][1];
            if ($pos > $offset) {
                end($stack)->parts[] = substr($value, $offset, $pos - $offset);
            }
            $offset = $pos + strlen($m[0][0]);
            $closing = '/' === $m[1][0];
            if ($closing) {
                if (count($stack) > 1) {
                    array_pop($stack);
                }
                continue;
            }
            $node = self::open($m[2][0], $m[3][0] ?? '');
            end($stack)->parts[] = $node;
            $stack[] = $node;
        }
        if ($offset < strlen($value)) {
            end($stack)->parts[] = substr($value, $offset);
        }

        return $root;
    }

    /** Straight quotes used as quotation marks become <q> (rendered with the locale's flip-flopping quotes). */
    private static function quotesToTags(string $v): string
    {
        // protect attribute values of the allowed tags
        $tags = [];
        $v = preg_replace_callback('~<[^<>]+>~', static function ($m) use (&$tags) {
            $tags[] = $m[0];

            return "\x01".(count($tags) - 1)."\x02";
        }, $v) ?? $v;
        $v = preg_replace('/(^|[\s(\[\x02])"(?=\S)(.*?\S)"(?=$|[\s.,;:!?)\]\x01])/u', '$1<q>$2</q>', $v) ?? $v;
        $v = preg_replace("/(^|[\\s(\\[\x02])'(?=\\S)(.*?\\S)'(?=$|[\\s.,;:!?)\\]\x01])/u", '$1<q>$2</q>', $v) ?? $v;

        return preg_replace_callback('/\x01(\d+)\x02/', static fn ($m) => $tags[(int) $m[1]], $v) ?? $v;
    }

    private static function open(string $tag, string $attr): Out
    {
        $f = match ($tag) {
            'q' => new Formatting(quotes: true),
            'i' => new Formatting(fontStyle: FontStyle::ITALIC),
            'b' => new Formatting(fontWeight: FontWeight::BOLD),
            'sup' => new Formatting(verticalAlign: VerticalAlign::SUP),
            'sub' => new Formatting(verticalAlign: VerticalAlign::SUB),
            'sc' => new Formatting(fontVariant: FontVariant::SMALL_CAPS),
            default => str_contains($attr, 'small-caps') ? new Formatting(fontVariant: FontVariant::SMALL_CAPS) : new Formatting(),
        };

        return new Out([], $f, noCase: str_contains($attr, 'nocase'));
    }
}
