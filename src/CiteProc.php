<?php

declare(strict_types=1);

namespace Survos\CiteProc;

use Survos\CiteProc\Data\Item;
use Survos\CiteProc\Locale\LocaleChain;
use Survos\CiteProc\Locale\LocaleRepository;
use Survos\CiteProc\Render\Context;
use Survos\CiteProc\Render\HtmlFormatter;
use Survos\CiteProc\Render\Markup;
use Survos\CiteProc\Render\Mode;
use Survos\CiteProc\Render\Out;
use Survos\CiteProc\Render\Renderer;
use Survos\CiteProc\Render\Sorter;
use Survos\CiteProc\Style\Formatting;
use Survos\CiteProc\Style\Style;
use Survos\CiteProc\Style\StyleParser;

/**
 * Renders CSL-JSON items with a CSL style.
 *
 *     $cp = new CiteProc(file_get_contents('apa.csl'));
 *     echo $cp->bibliography($items);
 *     echo $cp->citation([['id' => 'ITEM-1', 'locator' => '12']], $items);
 */
final class CiteProc
{
    public readonly Style $style;
    public readonly LocaleChain $locale;
    private readonly Renderer $renderer;
    private readonly HtmlFormatter $formatter;

    /** @var list<array{id:string, locator:?string, citation:int}> cites already processed, for positions */
    private array $history = [];
    private int $citationIndex = 0;

    public function __construct(Style|string $style, ?string $lang = null, ?LocaleRepository $locales = null)
    {
        $this->style = $style instanceof Style ? $style : StyleParser::parseStyle($style);
        $this->locale = LocaleChain::for($this->style, $lang, $locales);
        $this->renderer = new Renderer($this->style);
        $this->formatter = new HtmlFormatter($this->locale);
    }

    /** @param list<array<string,mixed>> $items CSL-JSON */
    public function bibliography(array $items): string
    {
        $entries = $this->bibliographyEntries($items);
        if ($entries === []) {
            return '';
        }
        $body = '';
        foreach ($entries as $e) {
            $body .= '  <div class="csl-entry">' . $e . "</div>\n";
        }
        return "<div class=\"csl-bib-body\">\n" . $body . '</div>';
    }

    /**
     * @param list<array<string,mixed>> $items CSL-JSON
     * @return list<string> one HTML fragment per entry, in bibliography order
     */
    public function bibliographyEntries(array $items): array
    {
        $bib = $this->style->bibliography;
        if ($bib === null) {
            return [];
        }
        $numbered = $this->numbered($items);
        $sorter = new Sorter($this->renderer, $this->locale);
        $sorted = $sorter->sort($bib->sort, $numbered, Mode::BIBLIOGRAPHY, static fn ($e) => [$e[0], [], $e[1]]);

        $layout = $bib->layout;
        $secondFieldAlign = $bib->secondFieldAlign;
        $entries = [];
        foreach ($sorted as [$item, $number]) {
            $ctx = new Context($this->style, $this->locale, $item, Mode::BIBLIOGRAPHY, [], $number);
            if ($secondFieldAlign !== null) {
                $entries[] = $this->alignedEntry($layout, $ctx);
                continue;
            }
            $out = $this->renderer->nodes($layout->children, $ctx, $layout->delimiter);
            $out = $this->renderer->decorate($out, $layout->formatting, $ctx);
            if ($out !== null) {
                $entries[] = $this->formatter->format($out);
            }
        }
        return $entries;
    }

    /**
     * Render one citation. Positions (first, subsequent, ibid) accumulate across calls;
     * call reset() to start a new document.
     *
     * @param list<array<string,mixed>> $cites citation items: id, locator, label, prefix, suffix
     * @param list<array<string,mixed>> $items CSL-JSON for every item that may be cited
     */
    public function citation(array $cites, array $items): string
    {
        $byId = [];
        foreach ($this->numbered($items) as [$item, $number]) {
            $byId[$item->id()] = [$item, $number];
        }
        $citation = $this->style->citation;
        if ($citation === null) {
            return '';
        }
        $entries = [];
        foreach ($cites as $cite) {
            $id = (string) ($cite['id'] ?? '');
            if (!isset($byId[$id])) {
                continue;
            }
            $entries[] = [$byId[$id][0], $cite, $byId[$id][1]];
        }
        $sorter = new Sorter($this->renderer, $this->locale);
        $entries = $sorter->sort($citation->sort, $entries, Mode::CITATION, static fn ($e) => $e);

        $this->citationIndex++;
        $outs = [];
        foreach ($entries as $i => [$item, $cite, $number]) {
            $cite['position'] = $this->position($item->id(), $cite, $i === 0, count($entries));
            $this->history[] = ['id' => $item->id(), 'locator' => isset($cite['locator']) ? (string) $cite['locator'] : null, 'citation' => $this->citationIndex];
            $ctx = new Context($this->style, $this->locale, $item, Mode::CITATION, $cite, $number);
            $out = $this->renderer->nodes($citation->layout->children, $ctx);
            if ($out === null) {
                continue;
            }
            // cite affixes may carry rich text (<i>, <sc>, ...)
            $prefix = (string) ($cite['prefix'] ?? '');
            $suffix = (string) ($cite['suffix'] ?? '');
            $outs[] = $prefix === '' && $suffix === '' ? $out : Out::of([
                $prefix === '' ? null : Markup::parse($prefix),
                $out,
                $suffix === '' ? null : Markup::parse($suffix),
            ]);
        }
        $layout = $citation->layout;
        $out = Out::of($outs, $layout->formatting, $layout->delimiter);
        return $this->formatter->format($out);
    }

    public function reset(): void
    {
        $this->history = [];
        $this->citationIndex = 0;
    }

    /** @return list<array{Item,int}> items with citation numbers (bibliography order unless sorted by citation-number) */
    private function numbered(array $items): array
    {
        $list = [];
        foreach (array_values($items) as $i => $data) {
            $list[] = [new Item(is_array($data) ? $data : (array) $data), $i + 1];
        }
        $bib = $this->style->bibliography;
        if ($bib?->sort !== null && $bib->sort->keys !== []) {
            $usesNumber = array_filter($bib->sort->keys, static fn ($k) => $k->variable === 'citation-number');
            if ($usesNumber === []) {
                $sorter = new Sorter($this->renderer, $this->locale);
                $sorted = $sorter->sort($bib->sort, $list, Mode::BIBLIOGRAPHY, static fn ($e) => [$e[0], [], $e[1]]);
                $byId = [];
                foreach ($sorted as $i => [$item]) {
                    $byId[spl_object_id($item)] = $i + 1;
                }
                $list = array_map(static fn ($e) => [$e[0], $byId[spl_object_id($e[0])]], $list);
            }
        }
        return $list;
    }

    private function position(string $id, array $cite, bool $firstInCitation, int $citeCount): int
    {
        $seen = array_filter($this->history, static fn ($h) => $h['id'] === $id);
        if ($seen === []) {
            return Renderer::POSITION_FIRST;
        }
        $prev = end($this->history);
        $prevIsSameCitationOrSingle = $prev['citation'] === $this->citationIndex
            || count(array_filter($this->history, static fn ($h) => $h['citation'] === $prev['citation'])) === 1;
        if ($prev['id'] === $id && $prevIsSameCitationOrSingle) {
            $locator = isset($cite['locator']) ? (string) $cite['locator'] : null;
            if ($locator === $prev['locator']) {
                return Renderer::POSITION_IBID;
            }
            if ($locator !== null) {
                return Renderer::POSITION_IBID_WITH_LOCATOR;
            }
        }
        return Renderer::POSITION_SUBSEQUENT;
    }

    private function alignedEntry(\Survos\CiteProc\Style\Layout $layout, Context $ctx): string
    {
        $first = null;
        $rest = [];
        foreach ($layout->children as $child) {
            $o = $this->renderer->node($child, $ctx);
            if ($o === null) {
                continue;
            }
            if ($first === null) {
                $first = $o;
            } else {
                $rest[] = $o;
            }
        }
        if ($first === null) {
            return '';
        }
        $f = $layout->formatting;
        $left = $this->formatter->format(new Out([$first], $f->withSuffix('')));
        $right = $this->formatter->format(Out::of($rest, $f->withPrefix(''), $layout->delimiter));
        return '<div class="csl-left-margin">' . $left . '</div><div class="csl-right-inline">' . $right . '</div>';
    }
}
