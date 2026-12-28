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
        $labelFirst = $names->name() !== null || $names->label() !== null ? $names->labelBeforeName() : ($inherit?->labelBeforeName() ?? false);
        $options = $ctx->nameOptions()->merge($name->options);
        if ($ctx->nameOverride !== null) {
            $options = $options->merge($ctx->nameOverride);
        }

        $variables = array_values(array_filter($names->variables, static fn ($v) => !in_array($v, $ctx->suppressed, true)));
        // editor + translator with identical names render once, labelled "editortranslator"
        if (in_array('editor', $variables, true) && in_array('translator', $variables, true)
            && $ctx->item->names('editor') !== [] && $ctx->item->names('editor') == $ctx->item->names('translator')) {
            $variables = array_values(array_diff($variables, ['translator']));
            $variables[array_search('editor', $variables, true)] = 'editortranslator';
        }

        $ctx->called += max(1, count($names->variables));
        $lists = [];
        $total = 0;
        foreach ($variables as $variable) {
            $values = $variable === 'editortranslator' ? $ctx->item->names('editor') : $ctx->item->names($variable);
            if ($values === []) {
                continue;
            }
            if ($options->form === NameForm::COUNT) {
                $total += count($this->truncate($values, $options, $ctx)[0]);
                $ctx->markRendered($variable);
                continue;
            }
            $list = $this->nameList($values, $name, $options, $etAl, $ctx);
            if ($list === null) {
                continue;
            }
            $ctx->markRendered($variable);
            if ($label !== null) {
                $l = $this->r->label($label, $ctx, $variable, count($values));
                $list = Out::of($labelFirst ? [$l, $list] : [$list, $l]);
            }
            $lists[] = $list;
        }

        if ($options->form === NameForm::COUNT) {
            $out = $total > 0 ? new Out([(string) $total]) : null;
            return $out === null ? $this->substitute($names, $ctx) : $this->r->decorate($out, $names->formatting, $ctx);
        }
        if ($lists === []) {
            return $this->substitute($names, $ctx);
        }
        $delimiter = $names->delimiter ?? $ctx->namesDelimiter() ?? '';
        return $this->r->decorate(Out::of($lists, null, $delimiter), $names->formatting, $ctx);
    }

    private function substitute(Node\Names $names, Context $ctx): ?Out
    {
        $sub = $names->substitute();
        if ($sub === null) {
            return null;
        }
        foreach ($sub->children as $child) {
            $saved = $ctx->recording;
            $ctx->recording = [];
            $out = $child instanceof Node\Names
                ? $this->render($child, $ctx, $names)
                : $this->r->node($child, $ctx);
            $used = $ctx->recording;
            $ctx->recording = $saved === null ? null : [...$saved, ...$used];
            if ($out !== null) {
                $ctx->suppressed = [...$ctx->suppressed, ...$used];
                return $this->r->decorate($out, $names->formatting, $ctx);
            }
        }
        return null;
    }

    /**
     * @param list<NameValue> $values
     * @return array{list<NameValue>, bool, ?NameValue} shown names, whether et-al applies, last name for et-al-use-last
     */
    private function truncate(array $values, NameOptions $o, Context $ctx): array
    {
        $min = $o->etAlMin;
        $first = $o->etAlUseFirst;
        if ($ctx->position() >= Renderer::POSITION_SUBSEQUENT && $ctx->mode === Mode::CITATION) {
            $min = $o->etAlSubsequentMin ?? $min;
            $first = $o->etAlSubsequentUseFirst ?? $first;
        }
        if ($min !== null && $first !== null && $first > 0 && count($values) >= $min && count($values) > $first) {
            $last = $o->etAlUseLast && count($values) >= $first + 2 ? $values[count($values) - 1] : null;
            return [array_slice($values, 0, $first), true, $last];
        }
        return [$values, false, null];
    }

    /** @param list<NameValue> $values */
    private function nameList(array $values, Node\Name $name, NameOptions $o, ?Node\EtAl $etAl, Context $ctx): ?Out
    {
        [$shown, $truncated, $last] = $this->truncate($values, $o, $ctx);
        $delimiter = $o->delimiter ?? ', ';

        $rendered = [];
        $inverted = [];
        foreach ($shown as $i => $n) {
            $inv = $o->nameAsSortOrder === NameAsSortOrder::ALL
                || ($o->nameAsSortOrder === NameAsSortOrder::FIRST && $i === 0);
            $rendered[] = $this->name($n, $name, $o, $inv && $o->form !== NameForm::SHORT, $ctx);
            $inverted[] = $inv && $o->form !== NameForm::SHORT && !$n->isLiteral();
        }
        $rendered = array_values(array_filter($rendered));
        if ($rendered === []) {
            return null;
        }
        $count = count($rendered);

        $parts = [];
        $andTerm = match (true) {
            $o->and === NameAnd::TEXT => $ctx->locale->term('and') ?? 'and',
            $o->and === NameAnd::SYMBOL => '&',
            default => null,
        };
        foreach ($rendered as $i => $out) {
            if ($i === 0) {
                $parts[] = $out;
                continue;
            }
            $isLast = $i === $count - 1;
            if ($isLast && $andTerm !== null && !$truncated) {
                $useDelim = match ($o->delimiterPrecedesLast ?? DelimiterBehavior::CONTEXTUAL) {
                    DelimiterBehavior::CONTEXTUAL => $count >= 3,
                    DelimiterBehavior::ALWAYS => true,
                    DelimiterBehavior::NEVER => false,
                    DelimiterBehavior::AFTER_INVERTED_NAME => $inverted[$i - 1],
                };
                $parts[] = ($useDelim ? $delimiter : ' ') . $andTerm . ' ';
            } else {
                $parts[] = $delimiter;
            }
            $parts[] = $out;
        }

        if ($truncated) {
            if ($last !== null) {
                $parts[] = $delimiter . '… ';
                $parts[] = $this->name($last, $name, $o, $o->nameAsSortOrder === NameAsSortOrder::ALL, $ctx);
            } else {
                $term = $ctx->locale->term($etAl?->term ?? 'et-al');
                if ($term !== null && $term !== '') {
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

    /** @param list<Out|string> $parts */
    private function mergeStrings(array $parts): array
    {
        return array_values(array_filter($parts, static fn ($p) => $p !== '' && $p !== null));
    }

    public function name(NameValue $n, Node\Name $style, NameOptions $o, bool $inverted, Context $ctx): ?Out
    {
        $familyPart = $style->part('family')?->formatting;
        $givenPart = $style->part('given')?->formatting;
        $fmt = function (?string $s, ?Formatting $f) use ($ctx): Out|string|null {
            if ($s === null || $s === '') {
                return null;
            }
            $out = Markup::parse($s);
            return $f === null ? $out : $this->r->decorate($out, $f, $ctx);
        };

        if ($n->isLiteral()) {
            $literal = $n->literal !== '' ? $n->literal : $n->family;
            return Out::of([$fmt($literal, $familyPart)]);
        }

        $given = $this->given($n->given, $o, $ctx);
        $demote = $ctx->style->demoteNonDroppingParticle;

        if (!$n->isRomanesque()) {
            // native (e.g. CJK) order: family then given, no inversion
            $sep = $n->isCjk() ? '' : ' ';
            if ($o->form === NameForm::SHORT) {
                return Out::of([$fmt($n->family, $familyPart)]);
            }
            return Out::of([$fmt($n->family, $familyPart), $n->given !== '' ? $sep : null, $fmt($n->given, $givenPart)]);
        }

        $ndp = $n->nonDroppingParticle;
        $glue = static fn (string ...$p) => trim(preg_replace('/\s+/', ' ', implode(' ', array_filter($p, static fn ($x) => $x !== ''))) ?? '');
        $joinParticle = static fn (string $particle, string $family) => $particle === ''
            ? $family
            : (preg_match('/[\'’\-]$/u', $particle) ? $particle . $family : $particle . ' ' . $family);

        if ($o->form === NameForm::SHORT) {
            return Out::of([$fmt($joinParticle($ndp, $n->family), $familyPart)]);
        }

        if (!$inverted || $n->staticOrdering) {
            $givenOut = $fmt($glue($given, $n->droppingParticle), $givenPart);
            $familyOut = $fmt($joinParticle($n->droppingParticle !== '' && $given === '' ? $glue($n->droppingParticle, $ndp) : $ndp, $n->family), $familyPart);
            $suffix = $n->suffix !== '' ? ($n->commaSuffix ? ', ' : ' ') . $n->suffix : null;
            return Out::of([$givenOut, $givenOut !== null ? ' ' : null, $familyOut, $suffix]);
        }

        $sep = $o->sortSeparator ?? ', ';
        if ($demote === DemoteParticle::NEVER) {
            $familyOut = $fmt($joinParticle($ndp, $n->family), $familyPart);
            $givenOut = $fmt($glue($given, $n->droppingParticle), $givenPart);
        } else {
            $familyOut = $fmt($n->family, $familyPart);
            $givenOut = $fmt($glue($given, $n->droppingParticle, $ndp), $givenPart);
        }
        $parts = [$familyOut];
        if ($givenOut !== null) {
            $parts[] = $sep;
            $parts[] = $givenOut;
        }
        if ($n->suffix !== '') {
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
        if ($given === '' || $o->initializeWith === null) {
            return $given;
        }
        $with = $o->initializeWith;
        $initialize = $o->initialize !== false;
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
            if ($tok === '-') {
                $hyphenBefore = true;
                continue;
            }
            [$word, $period] = $tok;
            if (preg_match('/^\p{Ll}/u', $word)) {
                [$piece, $initial] = [$word, false];
            } elseif ($initialize) {
                $letters = preg_match('/^\p{Lu}{2,3}$/u', $word) ? mb_str_split($word) : [mb_substr($word, 0, 1)];
                [$piece, $initial] = [implode('', array_map(static fn ($l) => $l . $with, $letters)), true];
            } elseif ($period || mb_strlen($word) === 1) {
                [$piece, $initial] = [$word . $with, true];
            } else {
                [$piece, $initial] = [$word, false];
            }

            if ($out === '') {
                $out = $piece;
            } elseif ($hyphenBefore && $hyphen) {
                $out = rtrim($out) . '-' . $piece;
            } elseif ($initial && $prevInitial) {
                $out .= $piece; // the previous initial already carries initialize-with
            } else {
                $out = rtrim($out) . ' ' . $piece;
            }
            $prevInitial = $initial;
            $hyphenBefore = false;
        }
        return rtrim($out);
    }
}
