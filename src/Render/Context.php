<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Data\Item;
use Survos\CiteProc\Locale\LocaleChain;
use Survos\CiteProc\Style\NameOptions;
use Survos\CiteProc\Style\Style;

/** Mutable per-item render state. */
final class Context
{
    /** variables already used by cs:substitute, suppressed for the rest of the item */
    public array $suppressed = [];
    /** group suppression counters */
    public int $called = 0;
    public int $rendered = 0;
    /** variables rendered while trying a substitute branch */
    public ?array $recording = null;

    /** disambiguate="true" conditions met so far */
    public int $conditionsTested = 0;
    /** name lists rendered so far */
    public int $nameListCount = 0;
    /** @var list<list<list<string>>> when probing: name list => name => its text at each given-name level */
    public array $nameLists = [];
    /** @var list<int> when probing: name list => names shown before et al. */
    public array $namesShown = [];
    /** a year suffix appears once per cite, on the first year; ranges hold it for their last year */
    public bool $yearSuffixDone = false;

    /**
     * @param array<string,mixed> $cite citation-item data: locator, label, prefix, suffix, position
     */
    public function __construct(
        public readonly Style $style,
        public readonly LocaleChain $locale,
        public readonly Item $item,
        public readonly Mode $mode,
        public readonly array $cite = [],
        public readonly int $citationNumber = 0,
        public readonly bool $sorting = false,
        /** for sort keys: names-min / names-use-first override */
        public readonly ?NameOptions $nameOverride = null,
        public readonly ?CiteState $state = null,
        /** rendering only to compare cites: records name lists, and shortens them as in subsequent cites */
        public readonly bool $probe = false,
    ) {
    }

    public function nameOptions(): NameOptions
    {
        $section = Mode::BIBLIOGRAPHY === $this->mode ? $this->style->bibliography : $this->style->citation;
        $o = $this->style->nameOptions;
        if (null !== $section) {
            $o = $o->merge($section->nameOptions);
        }

        return $o;
    }

    public function namesDelimiter(): ?string
    {
        $section = Mode::BIBLIOGRAPHY === $this->mode ? $this->style->bibliography : $this->style->citation;

        return $section?->namesDelimiter ?? $this->style->namesDelimiter;
    }

    public function english(): bool
    {
        $lang = (string) ($this->item->raw('language') ?? '');
        if ('' === $lang) {
            return str_starts_with($this->locale->lang, 'en');
        }

        return str_starts_with(strtolower($lang), 'en');
    }

    /** The year suffix to append to a rendered year (or citation label), at most once per cite. */
    public function takeImplicitYearSuffix(): string
    {
        if ($this->yearSuffixDone || null === $this->state || !$this->state->implicitSuffix) {
            return '';
        }
        $this->yearSuffixDone = true;

        return $this->state->yearSuffix ?? '';
    }

    public function position(): int
    {
        return (int) ($this->cite['position'] ?? 0);
    }

    public function markRendered(string $variable): void
    {
        ++$this->rendered;
        if (null !== $this->recording) {
            $this->recording[] = $variable;
        }
    }
}
