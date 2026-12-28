<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Data\Item;
use Survos\CiteProc\Locale\LocaleChain;
use Survos\CiteProc\Style\Citation;
use Survos\CiteProc\Style\Enum\GivennameRule;
use Survos\CiteProc\Style\Node;

/**
 * Tells apart items whose cites would read the same (CSL 1.0.2 §Disambiguation).
 *
 * In order: show more names and given names, test disambiguate="true" conditions, add year suffixes.
 * Names expand one step at a time, as in citeproc-js, and only steps that separate cites are kept.
 */
final class Disambiguator
{
    /** @var array<int, Item> */
    private array $items = [];
    /** @var array<int, int> */
    private array $numbers = [];
    /** @var array<int, CiteState> the decisions so far */
    private array $states = [];
    /** @var array<int, Context> how each item last rendered */
    private array $probes = [];

    private readonly bool $hasConditions;
    private readonly bool $implicitSuffix;

    public function __construct(private readonly Renderer $renderer, private readonly LocaleChain $locale)
    {
        $style = $renderer->style;
        $hasConditions = $hasSuffixVariable = false;
        $macros = [];
        $nodes = [...$style->citation->layout->children ?? [], ...$style->bibliography->layout->children ?? []];
        while (null !== $n = array_pop($nodes)) {
            if ($n instanceof Node\Text) {
                $hasSuffixVariable = $hasSuffixVariable || 'year-suffix' === $n->variable;
                if (null !== $n->macro && !isset($macros[$n->macro])) {
                    $macros[$n->macro] = true;
                    array_push($nodes, ...$style->macro($n->macro)->children ?? []);
                }
            } elseif ($n instanceof Node\Choose) {
                foreach ($n->branches as $branch) {
                    $hasConditions = $hasConditions || ($branch instanceof Node\IfBranch && null !== $branch->disambiguate);
                    array_push($nodes, ...$branch->nodes);
                }
            } elseif ($n instanceof Node\Group) {
                array_push($nodes, ...$n->children);
            } elseif ($n instanceof Node\Names) {
                array_push($nodes, ...$n->substitute()->children ?? []);
            }
        }
        $this->hasConditions = $hasConditions;
        $this->implicitSuffix = !$hasSuffixVariable;
    }

    /**
     * @param list<array{Item, int}> $numbered items with their citation numbers; suffixes follow that order
     *
     * @return array<string, CiteState> by item id
     */
    public function states(array $numbered): array
    {
        $citation = $this->renderer->style->citation;
        if (null === $citation || !($this->hasConditions || $citation->disambiguateAddNames
            || $citation->disambiguateAddGivenname || $citation->disambiguateAddYearSuffix)) {
            return [];
        }
        usort($numbered, static fn ($a, $b) => $a[1] <=> $b[1]);
        $this->states = $this->probes = [];
        $this->items = array_column($numbered, 0);
        $this->numbers = array_column($numbered, 1);
        foreach ($this->items as $i => $_) {
            $this->states[$i] = new CiteState();
        }

        $clusters = $this->clusters(array_keys($this->items), $this->states);
        if ($citation->disambiguateAddGivenname && GivennameRule::BY_CITE !== $citation->givennameRule) {
            $this->expandAmbiguousNames($citation->givennameRule);
            $clusters = $this->clusters(array_keys($this->items), $this->states);
        }
        foreach ($clusters as $cluster) {
            foreach ($this->separateByNames($cluster, $citation) as $c) {
                foreach ($this->hasConditions ? $this->separateByCondition($c) : [$c] as $same) {
                    if ($citation->disambiguateAddYearSuffix) {
                        $this->addYearSuffixes($same);
                    }
                }
            }
        }

        $byId = [];
        foreach ($this->items as $i => $item) {
            $byId[$item->id()] = $this->states[$i];
        }

        return $byId;
    }

    /**
     * Groups items by what their cites read like.
     *
     * @param list<int>             $ids
     * @param array<int, CiteState> $states
     *
     * @return list<list<int>> only the groups that are still ambiguous
     */
    private function clusters(array $ids, array $states, ?int &$groups = null): array
    {
        $byText = [];
        foreach ($ids as $i) {
            $byText[$this->text($i, $states[$i])][] = $i;
        }
        $groups = count($byText);

        return array_values(array_filter($byText, static fn ($g) => count($g) > 1));
    }

    private function text(int $i, CiteState $state): string
    {
        $style = $this->renderer->style;
        $ctx = new Context($style, $this->locale, $this->items[$i], Mode::CITATION, [], $this->numbers[$i], state: $state, probe: true);
        $this->probes[$i] = $ctx;

        // the key keeps a type prefix: numeric-looking strings must not become integer array keys
        return 'cite:'.($this->renderer->nodes($style->citation->layout->children ?? [], $ctx)?->plain() ?? '');
    }

    /** The global givenname rules: expand every name that another person's name reads like, ambiguous cite or not. */
    private function expandAmbiguousNames(GivennameRule $rule): void
    {
        $byText = [];
        foreach ($this->probes as $i => $ctx) {
            foreach ($ctx->nameLists as $list => $forms) {
                foreach ($forms as $n => $levels) {
                    if (!$rule->primaryOnly() || (0 === $list && 0 === $n)) {
                        $byText[$levels[0]][] = [$i, $list, $n, $levels];
                    }
                }
            }
        }
        foreach ($byText as $names) {
            foreach ($names as [$i, $list, $n, $levels]) {
                $rivals = array_filter($names, static fn ($o) => self::person($o[3]) !== self::person($levels));
                if ([] === $rivals) {
                    continue;
                }
                $last = count($levels) - 1;
                for ($level = 1; $level <= $last; ++$level) {
                    if ($rule->initialsOnly() && $level === $last) {
                        break; // the last level is always the full given name
                    }
                    if ($level === $last || !array_any($rivals, static fn ($o) => ($o[3][$level] ?? null) === $levels[$level])) {
                        $this->states[$i]->given[$list][$n] = $level;
                        break;
                    }
                }
            }
        }
    }

    /** @param list<string> $levels one name at each level; "J. J." and "J.J." are the same person */
    private static function person(array $levels): string
    {
        return mb_strtolower((string) preg_replace('/[^\p{L}\p{M}]+/u', '', end($levels)));
    }

    /**
     * @param list<int> $cluster
     *
     * @return list<list<int>> groups that names cannot separate
     */
    private function separateByNames(array $cluster, Citation $citation): array
    {
        $byCite = $citation->disambiguateAddGivenname && GivennameRule::BY_CITE === $citation->givennameRule;
        if (!$byCite && !$citation->disambiguateAddNames) {
            return [$cluster];
        }

        return $this->walk($cluster, $this->copies($cluster), 0, 0, 0, $byCite, $citation->disambiguateAddNames);
    }

    /**
     * Take the next step (raise a given name one level, or show one more name) until the cluster splits.
     *
     * @param list<int>             $cluster
     * @param array<int, CiteState> $trial   states with every step tried so far, useful or not
     *
     * @return list<list<int>>
     */
    private function walk(array $cluster, array $trial, int $list, int $name, int $level, bool $givens, bool $names): array
    {
        while (true) {
            $lists = $count = $shown = $levels = 0;
            foreach ($cluster as $i) {
                $ctx = $this->probes[$i];
                $lists = max($lists, count($ctx->nameLists));
                $count = max($count, count($ctx->nameLists[$list] ?? []));
                $shown = max($shown, $ctx->namesShown[$list] ?? 0);
                $levels = max($levels, count($ctx->nameLists[$list][$name] ?? []) - 1);
            }
            if ($list >= $lists) {
                return [$cluster];
            }
            if ($givens && $name < $shown && $level < $levels) {
                ++$level;
                foreach ($cluster as $i) {
                    $trial[$i]->given[$list][$name] = $level;
                }
            } elseif ($name + 1 < $shown) {
                ++$name;
                $level = 0;
                continue;
            } elseif ($names && $shown < $count) {
                $name = $shown;
                $level = 0;
                foreach ($cluster as $i) {
                    $trial[$i]->names[$list] = $shown + 1;
                }
            } else {
                ++$list;
                $name = $level = 0;
                continue;
            }

            $still = $this->clusters($cluster, $trial, $groups);
            if ($groups > 1) {
                break;
            }
        }

        foreach ($cluster as $i) {
            if ($level > 0) {
                $this->states[$i]->given[$list][$name] = $level;
            }
            if (isset($trial[$i]->names[$list])) {
                $this->states[$i]->names[$list] = $trial[$i]->names[$list];
            }
        }
        $out = [];
        foreach ($still as $c) {
            array_push($out, ...$this->walk($c, $trial, $list, $name, $level, $givens, $names));
        }

        return $out;
    }

    /**
     * @param list<int> $cluster
     *
     * @return list<list<int>> groups that disambiguate="true" conditions cannot separate
     */
    private function separateByCondition(array $cluster): array
    {
        $trial = $this->copies($cluster);
        $this->clusters($cluster, $trial);
        while (true) {
            $conditions = $trial[$cluster[0]]->conditions + 1;
            if (!array_any($cluster, fn ($i) => $this->probes[$i]->conditionsTested >= $conditions)) {
                return [$cluster];
            }
            foreach ($cluster as $i) {
                $trial[$i]->conditions = $conditions;
            }
            $still = $this->clusters($cluster, $trial, $groups);
            if ($groups > 1) {
                break;
            }
        }
        foreach ($cluster as $i) {
            $this->states[$i]->conditions = $conditions;
        }
        $out = [];
        foreach ($still as $c) {
            array_push($out, ...$this->separateByCondition($c));
        }

        return $out;
    }

    /** @param list<int> $cluster in bibliography order */
    private function addYearSuffixes(array $cluster): void
    {
        foreach ($cluster as $n => $i) {
            $suffix = '';
            for ($k = $n; $k >= 0; $k = intdiv($k, 26) - 1) {
                $suffix = chr(97 + $k % 26).$suffix;
            }
            $this->states[$i]->yearSuffix = $suffix;
            $this->states[$i]->implicitSuffix = $this->implicitSuffix;
        }
    }

    /**
     * @param list<int> $cluster
     *
     * @return array<int, CiteState>
     */
    private function copies(array $cluster): array
    {
        $copies = [];
        foreach ($cluster as $i) {
            $copies[$i] = clone $this->states[$i];
        }

        return $copies;
    }
}
