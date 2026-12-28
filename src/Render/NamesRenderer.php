<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Data\Name as NameValue;
use Survos\CiteProc\Style\Enum\DelimiterBehavior;
use Survos\CiteProc\Style\Enum\DemoteParticle;
use Survos\CiteProc\Style\Enum\NameAnd;
use Survos\CiteProc\Style\Enum\NameAsSortOrder;
use Survos\CiteProc\Style\Enum\NameForm;
use Survos\CiteProc\Style\Formatting;
use Survos\CiteProc\Style\NameOptions;
use Survos\CiteProc\Style\Node;

/** CSL 1.0.2 §Names: name lists, et-al, and/delimiters, inversion, initials, labels and substitution. */
final class NamesRenderer
{
    public function __construct(private readonly Renderer $r)
    {
    }

    public function render(Node\Names $names, Context $ctx, ?Node\Names $inherit = null): ?Out
    {
        $name = $names->name() ?? $inherit?->name() ?? new Node\Name();
        $etAl = $names->etAl() ?? $inherit?->etAl();
        $label = $names->label() ?? $inherit?->label();
        $labelFirst = null !== $names->name() || null !== $names->label() ? $names->labelBeforeName() : ($inherit?->labelBeforeName() ?? false);
        $options = $ctx->nameOptions()->merge($name->options);
        if (null !== $ctx->nameOverride) {
            $options = $options->merge($ctx->nameOverride);
        }

        $variables = array_values(array_filter($names->variables, static fn ($v) => !in_array($v, $ctx->suppressed, true)));
        // editor + translator with identical names render once, labelled "editortranslator"
        if (in_array('editor', $variables, true) && in_array('translator', $variables, true)
            && [] !== $ctx->item->names('editor') && $ctx->item->names('editor') == $ctx->item->names('translator')) {
            $variables = array_values(array_diff($variables, ['translator']));
            $variables[array_search('editor', $variables, true)] = 'editortranslator';
        }

        $ctx->called += max(1, count($names->variables));
        $lists = [];
        $total = 0;
        foreach ($variables as $variable) {
            $values = 'editortranslator' === $variable ? $ctx->item->names('editor') : $ctx->item->names($variable);
            if ([] === $values) {
                continue;
            }
            if (NameForm::COUNT === $options->form) {
                $total += count($this->truncate($values, $options, $ctx, null)[0]);
                $ctx->markRendered($variable);
                continue;
            }
            $list = $this->nameList($values, $name, $options, $etAl, $ctx);
            if (null === $list) {
                continue;
            }
            $ctx->markRendered($variable);
            if (null !== $label) {
                $l = $this->r->label($label, $ctx, $variable, count($values));
                $list = Out::of($labelFirst ? [$l, $list] : [$list, $l]);
            }
            $lists[] = $list;
        }

        if (NameForm::COUNT === $options->form) {
            $out = $total > 0 ? new Out([(string) $total]) : null;

            return null === $out ? $this->substitute($names, $ctx) : $this->r->decorate($out, $names->formatting, $ctx);
        }
        if ([] === $lists) {
            return $this->substitute($names, $ctx);
        }
        $delimiter = $names->delimiter ?? $ctx->namesDelimiter() ?? '';

        return $this->r->decorate(Out::of($lists, null, $delimiter), $names->formatting, $ctx);
    }

    private function substitute(Node\Names $names, Context $ctx): ?Out
    {
        $sub = $names->substitute();
        if (null === $sub) {
            return null;
        }
        foreach ($sub->children as $child) {
            $saved = $ctx->recording;
            $ctx->recording = [];
            $out = $child instanceof Node\Names
                ? $this->render($child, $ctx, $names)
                : $this->r->node($child, $ctx);
            $used = $ctx->recording;
            $ctx->recording = null === $saved ? null : [...$saved, ...$used];
            if (null !== $out) {
                $ctx->suppressed = [...$ctx->suppressed, ...$used];

                return $this->r->decorate($out, $names->formatting, $ctx);
            }
        }

        return null;
    }

    /**
     * @param list<NameValue> $values
     *
     * @return array{list<NameValue>, bool, ?NameValue} shown names, whether et-al applies, last name for et-al-use-last
     */
    private function truncate(array $values, NameOptions $o, Context $ctx, ?int $list): array
    {
        $min = $o->etAlMin;
        $first = $o->etAlUseFirst;
        if ($ctx->probe || ($ctx->position() >= Renderer::POSITION_SUBSEQUENT && Mode::CITATION === $ctx->mode)) {
            $min = $o->etAlSubsequentMin ?? $min;
            $first = $o->etAlSubsequentUseFirst ?? $first;
        }
        if (null !== $list && null !== $first && Mode::CITATION === $ctx->mode) {
            $first = max($first, $ctx->state->names[$list] ?? 0);
        }
        if (null !== $min && null !== $first && $first > 0 && count($values) >= $min && count($values) > $first) {
            $last = $o->etAlUseLast && count($values) >= $first + 2 ? $values[count($values) - 1] : null;

            return [array_slice($values, 0, $first), true, $last];
        }

        return [$values, false, null];
    }

    /** @param list<NameValue> $values */
    private function nameList(array $values, Node\Name $name, NameOptions $o, ?Node\EtAl $etAl, Context $ctx): ?Out
    {
        $list = $ctx->nameListCount++;
        [$shown, $truncated, $last] = $this->truncate($values, $o, $ctx, $list);
        if ($ctx->probe) {
            $ctx->namesShown[$list] = count($shown);
            $ctx->nameLists[$list] = array_map(fn (NameValue $n) => $this->levels($n, $name, $o, $ctx), $values);
        }
        $given = Mode::CITATION === $ctx->mode ? $ctx->state->given[$list] ?? [] : [];
        $delimiter = $o->delimiter ?? ', ';

        $rendered = [];
        $inverted = [];
        foreach ($shown as $i => $n) {
            $inv = NameAsSortOrder::ALL === $o->nameAsSortOrder
                || (NameAsSortOrder::FIRST === $o->nameAsSortOrder && 0 === $i);
            $rendered[] = $this->name($n, $name, self::expand($o, $given[$i] ?? 0), $inv && NameForm::SHORT !== $o->form, $ctx);
            $inverted[] = $inv && NameForm::SHORT !== $o->form && !$n->isLiteral();
        }
        $rendered = array_values(array_filter($rendered));
        if ([] === $rendered) {
            return null;
        }
        $count = count($rendered);

        $parts = [];
        $andTerm = match (true) {
            NameAnd::TEXT === $o->and => $ctx->locale->term('and') ?? 'and',
            NameAnd::SYMBOL === $o->and => '&',
            default => null,
        };
        foreach ($rendered as $i => $out) {
            if (0 === $i) {
                $parts[] = $out;
                continue;
            }
            $isLast = $i === $count - 1;
            if ($isLast && null !== $andTerm && !$truncated) {
                $useDelim = match ($o->delimiterPrecedesLast ?? DelimiterBehavior::CONTEXTUAL) {
                    DelimiterBehavior::CONTEXTUAL => $count >= 3,
                    DelimiterBehavior::ALWAYS => true,
                    DelimiterBehavior::NEVER => false,
                    DelimiterBehavior::AFTER_INVERTED_NAME => $inverted[$i - 1],
                };
                $parts[] = ($useDelim ? $delimiter : ' ').$andTerm.' ';
            } else {
                $parts[] = $delimiter;
            }
            $parts[] = $out;
        }

        if ($truncated) {
            if (null !== $last) {
                $parts[] = $delimiter.'… ';
                $parts[] = $this->name($last, $name, $o, NameAsSortOrder::ALL === $o->nameAsSortOrder, $ctx);
            } else {
                $term = $ctx->locale->term($etAl?->term ?? 'et-al');
                if (null !== $term && '' !== $term) {
                    $useDelim = match ($o->delimiterPrecedesEtAl ?? DelimiterBehavior::CONTEXTUAL) {
                        DelimiterBehavior::CONTEXTUAL => $count >= 2,
                        DelimiterBehavior::ALWAYS => true,
                        DelimiterBehavior::NEVER => false,
                        DelimiterBehavior::AFTER_INVERTED_NAME => end($inverted),
                    };
                    $parts[] = $useDelim ? $delimiter : ' ';
                    $parts[] = new Out([$term], $etAl?->formatting ?? new Formatting());
                }
            }
        }

        return $this->r->decorate(new Out($this->mergeStrings($parts)), $name->formatting, $ctx);
    }

    /**
     * Options that show more of the given name, for disambiguation. A short name goes to initials
     * (if the style has initialize-with) and then to the full given name; initials go to the full name.
     */
    private static function expand(NameOptions $o, int $level): NameOptions
    {
        if (0 === $level) {
            return $o;
        }
        $initials = NameForm::SHORT === $o->form && null !== $o->initializeWith && false !== $o->initialize;

        return $o->merge(new NameOptions(form: NameForm::LONG, initialize: $initials && 1 === $level ? null : false));
    }

    /** @return non-empty-list<string> the name as it reads at each level, up to the full given name */
    private function levels(NameValue $n, Node\Name $name, NameOptions $o, Context $ctx): array
    {
        $initializes = null !== $o->initializeWith && false !== $o->initialize;
        $max = (NameForm::SHORT === $o->form ? 1 : 0) + ($initializes ? 1 : 0);
        $out = [];
        for ($level = 0; $level <= $max; ++$level) {
            $out[] = $this->name($n, $name, self::expand($o, $level), false, $ctx)?->plain() ?? '';
        }

        return $out;
    }

    /** @param list<Out|string> $parts */
    private function mergeStrings(array $parts): array
    {
        return array_values(array_filter($parts, static fn ($p) => '' !== $p && null !== $p));
    }

    public function name(NameValue $n, Node\Name $style, NameOptions $o, bool $inverted, Context $ctx): ?Out
    {
        $familyPart = $style->part('family')?->formatting;
        $givenPart = $style->part('given')?->formatting;
        $fmt = function (?string $s, ?Formatting $f) use ($ctx): Out|string|null {
            if (null === $s || '' === $s) {
                return null;
            }
            $out = Markup::parse($s);

            return null === $f ? $out : $this->r->decorate($out, $f, $ctx);
        };

        if ($n->isLiteral()) {
            $literal = '' !== $n->literal ? $n->literal : $n->family;

            return Out::of([$fmt($literal, $familyPart)]);
        }

        $given = $this->given($n->given, $o, $ctx);
        $demote = $ctx->style->demoteNonDroppingParticle;

        if (!$n->isRomanesque()) {
            // native (e.g. CJK) order: family then given, no inversion
            $sep = $n->isCjk() ? '' : ' ';
            if (NameForm::SHORT === $o->form) {
                return Out::of([$fmt($n->family, $familyPart)]);
            }

            return Out::of([$fmt($n->family, $familyPart), '' !== $n->given ? $sep : null, $fmt($n->given, $givenPart)]);
        }

        $ndp = $n->nonDroppingParticle;
        $glue = static fn (string ...$p) => trim(preg_replace('/\s+/', ' ', implode(' ', array_filter($p, static fn ($x) => '' !== $x))) ?? '');
        $joinParticle = static fn (string $particle, string $family) => '' === $particle
            ? $family
            : (preg_match('/[\'’\-]$/u', $particle) ? $particle.$family : $particle.' '.$family);

        if (NameForm::SHORT === $o->form) {
            return Out::of([$fmt($joinParticle($ndp, $n->family), $familyPart)]);
        }

        if (!$inverted || $n->staticOrdering) {
            $givenOut = $fmt($glue($given, $n->droppingParticle), $givenPart);
            $familyOut = $fmt($joinParticle('' !== $n->droppingParticle && '' === $given ? $glue($n->droppingParticle, $ndp) : $ndp, $n->family), $familyPart);
            $suffix = '' !== $n->suffix ? ($n->commaSuffix ? ', ' : ' ').$n->suffix : null;

            return Out::of([$givenOut, null !== $givenOut ? ' ' : null, $familyOut, $suffix]);
        }

        $sep = $o->sortSeparator ?? ', ';
        if (DemoteParticle::NEVER === $demote) {
            $familyOut = $fmt($joinParticle($ndp, $n->family), $familyPart);
            $givenOut = $fmt($glue($given, $n->droppingParticle), $givenPart);
        } else {
            $familyOut = $fmt($n->family, $familyPart);
            $givenOut = $fmt($glue($given, $n->droppingParticle, $ndp), $givenPart);
        }
        $parts = [$familyOut];
        if (null !== $givenOut) {
            $parts[] = $sep;
            $parts[] = $givenOut;
        }
        if ('' !== $n->suffix) {
            $parts[] = $sep;
            $parts[] = $n->suffix;
        }

        return Out::of($parts);
    }

    /**
     * Initialize given names (CSL 1.0.2 §Name-part Formatting, citeproc-js-compatible):
     * "John Paul" → "J. P.", "Jean-Paul" → "J.-P.", "ME" → "M. E."; with initialize="false"
     * only existing initials are normalized ("M.E" → "M. E.").
     */
    private function given(string $given, NameOptions $o, Context $ctx): string
    {
        if ('' === $given || null === $o->initializeWith) {
            return $given;
        }
        $with = $o->initializeWith;
        $initialize = false !== $o->initialize;
        $hyphen = $ctx->style->initializeWithHyphen;

        // tokens: [text, hadPeriod] words, '-' hyphens, ' ' spaces
        preg_match_all('/(\p{L}[\p{L}\p{M}\'’]*)(\.?)|(-)|(\s+|\.)/u', $given, $m, PREG_SET_ORDER);
        $tokens = [];
        foreach ($m as $t) {
            if (($t[3] ?? '') === '-') {
                $tokens[] = '-';
            } elseif (($t[1] ?? '') !== '') {
                $tokens[] = [$t[1], ($t[2] ?? '') === '.'];
            }
        }

        $out = '';
        $prevInitial = false;
        $hyphenBefore = false;
        foreach ($tokens as $tok) {
            if ('-' === $tok) {
                $hyphenBefore = true;
                continue;
            }
            [$word, $period] = $tok;
            if (preg_match('/^\p{Ll}/u', $word)) {
                [$piece, $initial] = [$word, false];
            } elseif ($initialize) {
                $letters = preg_match('/^\p{Lu}{2,3}$/u', $word) ? mb_str_split($word) : [mb_substr($word, 0, 1)];
                [$piece, $initial] = [implode('', array_map(static fn ($l) => $l.$with, $letters)), true];
            } elseif ($period || 1 === mb_strlen($word)) {
                [$piece, $initial] = [$word.$with, true];
            } else {
                [$piece, $initial] = [$word, false];
            }

            if ('' === $out) {
                $out = $piece;
            } elseif ($hyphenBefore && $hyphen) {
                $out = rtrim($out).'-'.$piece;
            } elseif ($initial && $prevInitial) {
                $out .= $piece; // the previous initial already carries initialize-with
            } else {
                $out = rtrim($out).' '.$piece;
            }
            $prevInitial = $initial;
            $hyphenBefore = false;
        }

        return rtrim($out);
    }
}
