<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Style\Formatting;

/**
 * Intermediate output: a tree of formatted spans over plain (unescaped) text.
 * Affixes, quotes and punctuation are resolved only when the tree is serialised,
 * so output formats other than HTML can be added without touching the renderer.
 */
final class Out
{
    /** @param list<Out|string> $parts */
    public function __construct(
        public array $parts,
        public Formatting $formatting = new Formatting(),
        public string $delimiter = '',
        /** text-case does not apply inside (<span class="nocase"> in field values) */
        public bool $noCase = false,
    ) {
    }

    /** @param list<Out|string|null> $parts */
    public static function of(array $parts, ?Formatting $formatting = null, string $delimiter = ''): ?self
    {
        $parts = array_values(array_filter($parts, static fn ($p) => $p !== null && $p !== '' && !($p instanceof self && $p->isEmpty())));
        if ($parts === []) {
            return null;
        }
        return new self($parts, $formatting ?? new Formatting(), $delimiter);
    }

    public function isEmpty(): bool
    {
        foreach ($this->parts as $p) {
            if ($p instanceof self ? !$p->isEmpty() : $p !== '') {
                return false;
            }
        }
        return true;
    }

    /** Plain text, ignoring formatting but keeping affixes and delimiters (for sorting and comparisons). */
    public function plain(): string
    {
        $inner = implode($this->delimiter, array_map(static fn ($p) => $p instanceof self ? $p->plain() : $p, $this->parts));
        return $inner === '' ? '' : $this->formatting->prefix . $inner . $this->formatting->suffix;
    }

    /** @param callable(string): string $fn */
    public function mapStrings(callable $fn, bool $respectNoCase = true): self
    {
        if ($respectNoCase && $this->noCase) {
            return $this;
        }
        $copy = clone $this;
        $copy->parts = array_map(
            static fn ($p) => $p instanceof self ? $p->mapStrings($fn, $respectNoCase) : $fn($p),
            $this->parts,
        );
        return $copy;
    }
}
