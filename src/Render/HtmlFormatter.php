<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Locale\LocaleChain;
use Survos\CiteProc\Style\Enum\Display;
use Survos\CiteProc\Style\Enum\FontStyle;
use Survos\CiteProc\Style\Enum\FontVariant;
use Survos\CiteProc\Style\Enum\FontWeight;
use Survos\CiteProc\Style\Enum\TextDecoration;
use Survos\CiteProc\Style\Enum\VerticalAlign;

/** Serialises an Out tree to the HTML that citeproc-js and the CSL test suite use. */
final class HtmlFormatter
{
    public function __construct(private readonly LocaleChain $locale)
    {
    }

    public function format(Out|string|null $node): string
    {
        return $node === null ? '' : $this->node($node, ['italic' => false, 'bold' => false, 'smallcaps' => false, 'quotes' => 0]);
    }

    /** Unicode superscript letters (ordinal suffixes such as ʳᵉ, ª, º) render as <sup>, as citeproc-js does. */
    private const array SUPERSCRIPTS = [
        'ª' => 'a', 'º' => 'o', 'ᵃ' => 'a', 'ᵇ' => 'b', 'ᶜ' => 'c', 'ᵈ' => 'd', 'ᵉ' => 'e', 'ᶠ' => 'f', 'ᵍ' => 'g',
        'ʰ' => 'h', 'ⁱ' => 'i', 'ʲ' => 'j', 'ᵏ' => 'k', 'ˡ' => 'l', 'ᵐ' => 'm', 'ⁿ' => 'n', 'ᵒ' => 'o', 'ᵖ' => 'p',
        'ʳ' => 'r', 'ˢ' => 's', 'ᵗ' => 't', 'ᵘ' => 'u', 'ᵛ' => 'v', 'ʷ' => 'w', 'ˣ' => 'x', 'ʸ' => 'y', 'ᶻ' => 'z',
        '¹' => '1', '²' => '2', '³' => '3', '⁰' => '0', '⁴' => '4', '⁵' => '5', '⁶' => '6', '⁷' => '7', '⁸' => '8', '⁹' => '9',
    ];

    public static function escape(string $s): string
    {
        $s = str_replace(['&', '<', '>'], ['&#38;', '&#60;', '&#62;'], $s);
        if (preg_match('/[ªºᵃ-ᶻʰ-ʸˡ-ˣⁱⁿ¹²³⁰-⁹]/u', $s)) {
            $s = strtr($s, array_map(static fn ($c) => "<sup>$c</sup>", self::SUPERSCRIPTS));
        }
        return $s;
    }

    /** @param array{italic:bool,bold:bool,smallcaps:bool,quotes:int} $state */
    private function node(Out|string $node, array $state): string
    {
        if (is_string($node)) {
            return self::escape($node);
        }
        $f = $node->formatting;

        // flip-flop: italic inside italic renders as normal, etc.
        $wrap = [];
        if ($f->fontStyle !== null) {
            $on = $f->fontStyle !== FontStyle::NORMAL;
            if ($on && !$state['italic']) {
                $wrap[] = ['<i>', '</i>'];
                $state['italic'] = true;
            } elseif ($state['italic']) {
                $wrap[] = ['<span style="font-style:normal;">', '</span>'];
                $state['italic'] = false;
            }
        }
        if ($f->fontVariant !== null) {
            $on = $f->fontVariant === FontVariant::SMALL_CAPS;
            if ($on && !$state['smallcaps']) {
                $wrap[] = ['<span style="font-variant:small-caps;">', '</span>'];
                $state['smallcaps'] = true;
            } elseif (!$on && $state['smallcaps']) {
                $wrap[] = ['<span style="font-variant:normal;">', '</span>'];
                $state['smallcaps'] = false;
            }
        }
        if ($f->fontWeight !== null) {
            $on = $f->fontWeight === FontWeight::BOLD;
            if ($on && !$state['bold']) {
                $wrap[] = ['<b>', '</b>'];
                $state['bold'] = true;
            } elseif (!$on && $state['bold']) {
                $wrap[] = ['<span style="font-weight:normal;">', '</span>'];
                $state['bold'] = false;
            }
        }
        if ($f->textDecoration === TextDecoration::UNDERLINE) {
            $wrap[] = ['<span style="text-decoration:underline;">', '</span>'];
        }
        if ($f->verticalAlign === VerticalAlign::SUP) {
            $wrap[] = ['<sup>', '</sup>'];
        } elseif ($f->verticalAlign === VerticalAlign::SUB) {
            $wrap[] = ['<sub>', '</sub>'];
        }

        $quoted = $f->quotes;
        if ($quoted) {
            $state['quotes']++;
        }

        $inner = '';
        $first = true;
        foreach ($node->parts as $part) {
            $s = $this->node($part, $state);
            if ($s === '') {
                continue;
            }
            $inner = $first ? $s : Punctuation::join(Punctuation::join($inner, self::escape($node->delimiter), $this->pq()), $s, $this->pq());
            $first = false;
        }
        if ($inner === '') {
            return '';
        }

        if ($quoted) {
            $inner = $this->quote($inner, $state['quotes'] % 2 === 0);
        }
        foreach ($wrap as [$open, $close]) {
            $inner = $open . $inner . $close;
        }

        $out = Punctuation::join(Punctuation::join(self::escape($f->prefix), $inner, $this->pq()), self::escape($f->suffix), $this->pq());

        if ($f->display !== null) {
            $out = sprintf('<div class="csl-%s">%s</div>', $f->display->value, $out);
        }
        return $out;
    }

    private function pq(): bool
    {
        return $this->locale->punctuationInQuote();
    }

    private function quote(string $s, bool $inner): string
    {
        $open = $this->locale->term($inner ? 'open-inner-quote' : 'open-quote') ?? ($inner ? '‘' : '“');
        $close = $this->locale->term($inner ? 'close-inner-quote' : 'close-quote') ?? ($inner ? '’' : '”');
        return self::escape($open) . $s . self::escape($close);
    }
}
