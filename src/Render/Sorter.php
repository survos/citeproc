<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Data\Item;
use Survos\CiteProc\Locale\LocaleChain;
use Survos\CiteProc\Style\Enum\NameAsSortOrder;
use Survos\CiteProc\Style\Enum\SortDirection;
use Survos\CiteProc\Style\Enum\TermForm;
use Survos\CiteProc\Style\NameOptions;
use Survos\CiteProc\Style\Node\Name;
use Survos\CiteProc\Style\Sort;
use Survos\CiteProc\Style\SortKey;

/** CSL 1.0.2 §Sorting: keys in order, empty values last, names in sort order, dates as Y-M-D keys. */
final class Sorter
{
    private readonly \Collator $collator;

    public function __construct(private readonly Renderer $r, private readonly LocaleChain $locale)
    {
        $this->collator = new \Collator(str_replace('-', '_', $locale->lang));
    }

    /**
     * @template T
     *
     * @param list<T>                              $entries
     * @param callable(T): array{Item, array, int} $context item, cite data and citation number of an entry
     *
     * @return list<T>
     */
    public function sort(?Sort $sort, array $entries, Mode $mode, callable $context): array
    {
        if (null === $sort || [] === $sort->keys) {
            return $entries;
        }
        $keyed = [];
        foreach ($entries as $i => $e) {
            [$item, $cite, $number] = $context($e);
            $keys = [];
            foreach ($sort->keys as $k) {
                $keys[] = $this->key($k, $item, $cite, $number, $mode);
            }
            $keyed[] = [$keys, $i, $e];
        }
        usort($keyed, function ($a, $b) use ($sort) {
            foreach ($sort->keys as $n => $k) {
                $x = $a[0][$n];
                $y = $b[0][$n];
                if ($x === $y) {
                    continue;
                }
                if (null === $x) {
                    return 1;
                }
                if (null === $y) {
                    return -1;
                }
                $c = is_int($x) && is_int($y) ? $x <=> $y : $this->collator->compare((string) $x, (string) $y);
                if (0 !== $c) {
                    return SortDirection::DESCENDING === $k->direction ? -$c : $c;
                }
            }

            return $a[1] <=> $b[1];
        });

        return array_map(static fn ($k) => $k[2], $keyed);
    }

    private function key(SortKey $k, Item $item, array $cite, int $number, Mode $mode): string|int|null
    {
        $override = new NameOptions(
            etAlMin: $k->namesMin,
            etAlUseFirst: $k->namesUseFirst,
            etAlUseLast: $k->namesUseLast,
            nameAsSortOrder: NameAsSortOrder::ALL,
        );
        $ctx = new Context($this->r->style, $this->locale, $item, $mode, $cite, $number, sorting: true, nameOverride: $override);

        if (null !== $k->macro) {
            $macro = $this->r->style->macro($k->macro);
            $out = null === $macro ? null : $this->r->nodes($macro->children, $ctx);
            $s = null === $out ? '' : $this->clean($out->plain());

            return '' === $s ? null : $s;
        }

        $v = $k->variable;
        if (null === $v) {
            return null;
        }
        if ('citation-number' === $v) {
            return $number;
        }
        if (in_array($v, Item::NAME_VARIABLES, true)) {
            $names = $item->names($v);
            if ([] === $names) {
                return null;
            }
            $nr = new NamesRenderer($this->r);
            $parts = [];
            foreach ($names as $n) {
                $parts[] = $nr->name($n, new Name(), $ctx->nameOptions()->merge($override), true, $ctx)?->plain() ?? '';
            }

            return $this->clean(implode(' ', $parts));
        }
        if (in_array($v, Item::DATE_VARIABLES, true)) {
            return $item->date($v)?->sortKey();
        }
        $s = $this->r->variableValue($v, TermForm::LONG, $ctx);
        if (null === $s) {
            return null;
        }
        if (is_numeric($s)) {
            return (int) $s;
        }
        if (preg_match('/^\d+/', $s, $m) && in_array($v, ['volume', 'issue', 'number', 'edition', 'page', 'locator', 'chapter-number'], true)) {
            return (int) $m[0];
        }

        return $this->clean(strip_tags($s));
    }

    private function clean(string $s): string
    {
        // ignore leading punctuation and markup for comparison
        return trim(preg_replace('/^[\s"“‘\'\[(]+/u', '', $s) ?? $s);
    }
}
