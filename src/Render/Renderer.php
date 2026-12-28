<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Data\Item;
use Survos\CiteProc\Style\Enum\MatchMode;
use Survos\CiteProc\Style\Enum\NumberForm;
use Survos\CiteProc\Style\Enum\Plural;
use Survos\CiteProc\Style\Enum\TermForm;
use Survos\CiteProc\Style\Formatting;
use Survos\CiteProc\Style\Node;
use Survos\CiteProc\Style\Style;

/** Walks the style model for one item and produces an Out tree (CSL 1.0.2 §Rendering Elements). */
final class Renderer
{
    public const int POSITION_FIRST = 0;
    public const int POSITION_SUBSEQUENT = 1;
    public const int POSITION_IBID = 2;
    public const int POSITION_IBID_WITH_LOCATOR = 3;

    private readonly NamesRenderer $names;
    private readonly DateRenderer $dates;

    public function __construct(public readonly Style $style)
    {
        $this->names = new NamesRenderer($this);
        $this->dates = new DateRenderer($this);
    }

    /** @param list<Node\Node> $nodes */
    public function nodes(array $nodes, Context $ctx, string $delimiter = ''): ?Out
    {
        $parts = [];
        foreach ($nodes as $n) {
            if ($n instanceof Node\Choose) {
                // the chosen branch's elements are spliced into the parent, so its delimiter applies between them
                foreach ($this->branch($n, $ctx) ?? [] as $child) {
                    $parts[] = $child instanceof Node\Choose ? $this->nodes([$child], $ctx, $delimiter) : $this->node($child, $ctx);
                }
                continue;
            }
            $parts[] = $this->node($n, $ctx);
        }

        return Out::of($parts, null, $delimiter);
    }

    public function node(Node\Node $n, Context $ctx): ?Out
    {
        return match (true) {
            $n instanceof Node\Text => $this->text($n, $ctx),
            $n instanceof Node\Group => $this->group($n, $ctx),
            $n instanceof Node\Choose => $this->choose($n, $ctx),
            $n instanceof Node\Names => $this->names->render($n, $ctx),
            $n instanceof Node\Date => $this->dates->render($n, $ctx),
            $n instanceof Node\Number => $this->number($n, $ctx),
            $n instanceof Node\Label => $this->label($n, $ctx),
            default => null,
        };
    }

    /** Apply strip-periods and text-case to the content, then wrap it with the element's formatting and affixes. */
    public function decorate(?Out $out, Formatting $f, Context $ctx): ?Out
    {
        if (null === $out || $out->isEmpty()) {
            return null;
        }
        if ($f->stripPeriods) {
            $out = $out->mapStrings(static fn (string $s) => str_replace('.', '', $s), false);
        }
        if (null !== $f->textCase) {
            $out = TextCaser::apply($out, $f->textCase, $ctx->english());
        }
        if ($f->isEmpty()) {
            return $out;
        }

        return new Out([$out], $f);
    }

    private function text(Node\Text $t, Context $ctx): ?Out
    {
        $out = null;
        if (null !== $t->variable) {
            ++$ctx->called;
            $out = $this->variable($t->variable, $t->form, $ctx);
            if (null !== $out) {
                $ctx->markRendered($t->variable);
                if ('citation-label' === $t->variable) {
                    $out = Out::of([$out, $ctx->takeImplicitYearSuffix()]);
                }
            }
        } elseif (null !== $t->macro) {
            $macro = $this->style->macro($t->macro);
            $out = null === $macro ? null : $this->nodes($macro->children, $ctx);
        } elseif (null !== $t->term) {
            $s = $ctx->locale->term($t->term, $t->form, $t->plural);
            $out = null === $s || '' === $s ? null : new Out([$s]);
        } elseif (null !== $t->value) {
            $out = '' === $t->value ? null : new Out([$t->value]);
        }

        return $this->decorate($out, $t->formatting, $ctx);
    }

    /** The value of a standard (string or number) variable as rich text. */
    public function variable(string $name, TermForm $form, Context $ctx): ?Out
    {
        if (in_array($name, $ctx->suppressed, true)) {
            return null;
        }
        $value = $this->variableValue($name, $form, $ctx);
        if (null === $value || '' === $value) {
            return null;
        }
        if ('page' === $name || ('locator' === $name && ($ctx->cite['label'] ?? 'page') === 'page')) {
            $delim = $ctx->locale->term('page-range-delimiter') ?? '–';
            $value = Numbers::pageRange($value, $this->style->pageRangeFormat, $delim);
        }
        if (in_array($name, ['URL', 'DOI', 'PMID', 'PMCID', 'ISBN', 'ISSN'], true)) {
            return new Out([$value], noCase: true);
        }

        return Markup::parse($value);
    }

    public function variableValue(string $name, TermForm $form, Context $ctx): ?string
    {
        if (in_array($name, $ctx->suppressed, true)) {
            return null;
        }

        return match ($name) {
            'citation-number' => $ctx->citationNumber > 0 ? (string) $ctx->citationNumber : null,
            'locator' => isset($ctx->cite['locator']) && '' !== $ctx->cite['locator'] ? (string) $ctx->cite['locator'] : null,
            'first-reference-note-number' => isset($ctx->cite['first-reference-note-number']) ? (string) $ctx->cite['first-reference-note-number'] : null,
            'year-suffix' => $ctx->cite['year-suffix'] ?? $ctx->state?->yearSuffix,
            'citation-label' => $ctx->item->string('citation-label') ?? self::citationLabel($ctx->item),
            'page-first' => ($p = $ctx->item->string('page-first') ?? $ctx->item->string('page')) !== null
                ? (preg_match('/^\s*([a-zA-Z]*\d+[a-zA-Z]*)/', $p, $m) ? $m[1] : $p) : null,
            default => TermForm::SHORT === $form
                ? ($ctx->item->string($name.'-short') ?? $ctx->item->string($name))
                : $ctx->item->string($name),
        };
    }

    /** citeproc-js's default trigraph: "Asth00", "BrCh98", "DEFG26". */
    private static function citationLabel(Item $item): ?string
    {
        $names = array_find(array_map($item->names(...), Item::NAME_VARIABLES), static fn ($n) => [] !== $n) ?? [];
        $names = array_slice($names, 0, 4);
        if ([] === $names) {
            return null;
        }
        $length = [1 => 4, 2 => 2, 3 => 2, 4 => 1][count($names)];
        $label = '';
        foreach ($names as $i => $n) {
            // three names share four letters: Aa + A + A
            $label .= mb_substr('' !== $n->family ? $n->family : $n->literal, 0, 3 === count($names) && $i > 0 ? 1 : $length);
        }
        $year = $item->date('issued')?->start[0];

        return $label.(null === $year ? '' : substr((string) $year, -2));
    }

    public function hasVariable(string $name, Context $ctx): bool
    {
        if (in_array($name, $ctx->suppressed, true)) {
            return false;
        }

        return match ($name) {
            'locator', 'citation-number', 'first-reference-note-number', 'year-suffix', 'citation-label', 'page-first' => null !== $this->variableValue($name, TermForm::LONG, $ctx),
            default => $ctx->item->has($name),
        };
    }

    private function group(Node\Group $g, Context $ctx): ?Out
    {
        [$c0, $r0] = [$ctx->called, $ctx->rendered];
        $ctx->called = $ctx->rendered = 0;
        $out = $this->nodes($g->children, $ctx, $g->delimiter);
        [$c, $r] = [$ctx->called, $ctx->rendered];
        $ctx->called = $c0 + $c;
        $ctx->rendered = $r0 + $r;
        if ($c > 0 && 0 === $r) {
            return null;
        }

        return $this->decorate($out, $g->formatting, $ctx);
    }

    private function choose(Node\Choose $c, Context $ctx): ?Out
    {
        $children = $this->branch($c, $ctx);

        return null === $children ? null : $this->nodes($children, $ctx);
    }

    /** @return list<Node\Node>|null the children of the first matching branch */
    private function branch(Node\Choose $c, Context $ctx): ?array
    {
        foreach ($c->branches as $branch) {
            if ($branch instanceof Node\ElseBranch || ($branch instanceof Node\IfBranch && $this->test($branch, $ctx))) {
                return $branch->nodes;
            }
        }

        return null;
    }

    private function test(Node\IfBranch $b, Context $ctx): bool
    {
        $results = [];
        foreach ($b->type as $t) {
            $results[] = $ctx->item->type() === $t;
        }
        foreach ($b->variable as $v) {
            $results[] = $this->hasVariable($v, $ctx);
        }
        foreach ($b->isNumeric as $v) {
            $value = $this->variableValue($v, TermForm::LONG, $ctx);
            $results[] = null !== $value && Numbers::isNumeric($value);
        }
        foreach ($b->isUncertainDate as $v) {
            $results[] = $ctx->item->date($v)?->circa ?? false;
        }
        foreach ($b->locator as $l) {
            $label = $ctx->cite['label'] ?? 'page';
            $results[] = isset($ctx->cite['locator']) && ($label === $l || ('sub-verbo' === $l && 'sub verbo' === $label));
        }
        foreach ($b->position as $p) {
            $pos = $ctx->position();
            $results[] = Mode::CITATION === $ctx->mode && match ($p) {
                'first' => self::POSITION_FIRST === $pos,
                'subsequent' => $pos >= self::POSITION_SUBSEQUENT,
                'ibid' => $pos >= self::POSITION_IBID,
                'ibid-with-locator' => self::POSITION_IBID_WITH_LOCATOR === $pos,
                'near-note' => !empty($ctx->cite['near-note']),
                default => false,
            };
        }
        if (null !== $b->disambiguate) {
            $results[] = (++$ctx->conditionsTested <= ($ctx->state->conditions ?? 0)) === $b->disambiguate;
        }
        if ([] === $results) {
            return false;
        }

        return match ($b->match) {
            MatchMode::ALL => !in_array(false, $results, true),
            MatchMode::ANY => in_array(true, $results, true),
            MatchMode::NONE => !in_array(true, $results, true),
        };
    }

    private function number(Node\Number $n, Context $ctx): ?Out
    {
        ++$ctx->called;
        $value = $this->variableValue($n->variable, TermForm::LONG, $ctx);
        if (null === $value || '' === $value) {
            return null;
        }
        $ctx->markRendered($n->variable);
        if (!Numbers::isNumeric($value)) {
            return $this->decorate(Markup::parse($value), $n->formatting, $ctx);
        }
        $gender = $ctx->locale->gender($this->termForVariable($n->variable, $ctx));
        $formatted = preg_replace_callback(
            '/(\d+)|\s*([-–])\s*|\s*(,|&)\s*|\s+(and)\s+/u',
            function ($m) use ($n, $ctx, $gender) {
                if (($m[1] ?? '') !== '') {
                    $i = (int) $m[1];

                    return match ($n->form) {
                        NumberForm::NUMERIC => $m[1],
                        NumberForm::ORDINAL => $ctx->locale->ordinal($i, $gender),
                        NumberForm::LONG_ORDINAL => $ctx->locale->longOrdinal($i, $gender),
                        NumberForm::ROMAN => Numbers::roman($i),
                    };
                }
                if (($m[2] ?? '') !== '') {
                    return '–';
                }
                if (($m[3] ?? '') !== '') {
                    return ',' === $m[3] ? ', ' : ' & ';
                }

                return ' '.($ctx->locale->term('and') ?? 'and').' ';
            },
            $value,
        );

        return $this->decorate(new Out([$formatted]), $n->formatting, $ctx);
    }

    /** The term a number or label variable is counted with ("number-of-pages" → "page"). */
    public function termForVariable(string $variable, Context $ctx): string
    {
        return match ($variable) {
            'locator' => str_replace(' ', '-', (string) ($ctx->cite['label'] ?? 'page')),
            'number-of-pages', 'page-first' => 'page',
            'number-of-volumes' => 'volume',
            'chapter-number' => 'chapter',
            'collection-number' => 'collection-number',
            default => $variable,
        };
    }

    public function label(Node\Label $l, Context $ctx, ?string $variable = null, ?int $count = null): ?Out
    {
        $variable ??= $l->variable;
        if (null === $variable) {
            return null;
        }
        if (null === $count) {
            $value = $this->variableValue($variable, TermForm::LONG, $ctx);
            if (null === $value) {
                return null;
            }
            $plural = Numbers::isPlural($value, str_starts_with($variable, 'number-of-'));
            if (str_starts_with($variable, 'number-of-') && !is_numeric(trim($value))) {
                return null;
            }
        } else {
            $plural = $count > 1;
        }
        $plural = match ($l->plural) {
            Plural::ALWAYS => true,
            Plural::NEVER => false,
            Plural::CONTEXTUAL => $plural,
        };
        $term = $ctx->locale->term($this->termForVariable($variable, $ctx), $l->form, $plural);
        if (null === $term || '' === $term) {
            return null;
        }

        return $this->decorate(new Out([$term]), $l->formatting, $ctx);
    }

    public function newContext(Item $item, \Survos\CiteProc\Locale\LocaleChain $locale, Mode $mode, array $cite = [], int $number = 0): Context
    {
        return new Context($this->style, $locale, $item, $mode, $cite, $number);
    }
}
