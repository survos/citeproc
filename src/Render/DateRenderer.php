<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

use Survos\CiteProc\Data\DateValue;
use Survos\CiteProc\Style\Enum\DatePartName;
use Survos\CiteProc\Style\Enum\DatePartsScope;
use Survos\CiteProc\Style\Enum\TermForm;
use Survos\CiteProc\Style\Formatting;
use Survos\CiteProc\Style\Node\Date;
use Survos\CiteProc\Style\Node\DatePart;

/** CSL 1.0.2 §Date: localized and non-localized dates, date-part forms, seasons, ranges. */
final class DateRenderer
{
    private const array RANK = ['year' => 0, 'month' => 1, 'day' => 2];

    public function __construct(private readonly Renderer $r)
    {
    }

    public function render(Date $date, Context $ctx): ?Out
    {
        ++$ctx->called;
        if (in_array($date->variable, $ctx->suppressed, true)) {
            return null;
        }
        $value = $ctx->item->date($date->variable);
        if (null === $value) {
            return null;
        }
        $ctx->markRendered($date->variable);

        if ($value->isLiteral()) {
            return $this->r->decorate(Markup::parse($value->literal), $date->formatting, $ctx);
        }

        [$parts, $delimiter, $outer] = $this->resolve($date, $ctx);
        if ($ctx->sorting) {
            return new Out([$value->sortKey()]);
        }

        $done = $ctx->yearSuffixDone;
        $ctx->yearSuffixDone = $done || 'accessed' === $date->variable;
        $out = $value->isRange()
            ? $this->range($value, $parts, $delimiter, $ctx)
            : $this->single($value->start, $value->season, $parts, $delimiter, $ctx);

        if ('accessed' === $date->variable) {
            $ctx->yearSuffixDone = $done;
        }
        if (null === $out) {
            return null;
        }
        if (null !== $outer) {
            $out = $this->r->decorate($out, $outer, $ctx);
        }

        return $this->r->decorate($out, $date->formatting, $ctx);
    }

    /** @return array{list<DatePart>, string, ?Formatting} parts in order, delimiter, locale date's own formatting */
    private function resolve(Date $date, Context $ctx): array
    {
        if (null === $date->form) {
            return [$date->parts, $date->delimiter, null];
        }
        $localized = $ctx->locale->date($date->form);
        if (null === $localized) {
            return [$date->parts, $date->delimiter, null];
        }
        $wanted = match ($date->scope) {
            DatePartsScope::YEAR => ['year'],
            DatePartsScope::YEAR_MONTH => ['year', 'month'],
            DatePartsScope::YEAR_MONTH_DAY => ['year', 'month', 'day'],
        };
        $overrides = [];
        foreach ($date->parts as $p) {
            $overrides[$p->name->value] = $p;
        }
        $parts = [];
        foreach ($localized->parts as $p) {
            if (!in_array($p->name->value, $wanted, true)) {
                continue;
            }
            $parts[] = isset($overrides[$p->name->value]) ? $p->overriddenBy($overrides[$p->name->value]) : $p;
        }

        return [$parts, $localized->delimiter, $localized->formatting->isEmpty() ? null : $localized->formatting];
    }

    /** @param array{?int,?int,?int} $d */
    private function single(array $d, ?int $season, array $parts, string $delimiter, Context $ctx, bool $stripFirstPrefix = false, bool $stripLastSuffix = false): ?Out
    {
        $rendered = [];
        foreach ($parts as $p) {
            $o = $this->part($p, $d, $season, $ctx);
            if (null !== $o) {
                $rendered[] = [$p, $o];
            }
        }
        if ([] === $rendered) {
            return null;
        }
        $outs = [];
        $n = count($rendered);
        foreach ($rendered as $i => [$p, $o]) {
            $f = $p->formatting;
            if ($stripFirstPrefix && 0 === $i) {
                $f = $f->withPrefix('');
            }
            if ($stripLastSuffix && $i === $n - 1) {
                $f = $f->withSuffix('');
            }
            $outs[] = $this->r->decorate($o, $f, $ctx);
        }

        return Out::of($outs, null, $delimiter);
    }

    /**
     * @param array{?int,?int,?int} $d
     */
    private function part(DatePart $p, array $d, ?int $season, Context $ctx): ?Out
    {
        [$year, $month, $day] = $d;
        $form = $p->form;
        $s = match ($p->name) {
            DatePartName::YEAR => null === $year ? null : $this->year($year, $form, $ctx).$ctx->takeImplicitYearSuffix(),
            DatePartName::MONTH => null !== $month
                ? $this->month($month, $form, $ctx)
                : (null !== $season && null !== $year ? $this->season($season, $form, $ctx) : null),
            DatePartName::DAY => null === $day || null === $month ? null : $this->day($day, $form, $month, $ctx),
        };

        return null === $s || '' === $s ? null : new Out([$s]);
    }

    private function year(int $y, ?string $form, Context $ctx): string
    {
        if ($y < 0) {
            return abs($y).($ctx->locale->term('bc') ?? 'BC');
        }
        if ($y < 1000) {
            return $y.($ctx->locale->term('ad') ?? 'AD');
        }

        return 'short' === $form ? substr((string) $y, -2) : (string) $y;
    }

    private function month(int $m, ?string $form, Context $ctx): ?string
    {
        return match ($form ?? 'long') {
            'numeric' => (string) $m,
            'numeric-leading-zeros' => sprintf('%02d', $m),
            'short' => $ctx->locale->term(sprintf('month-%02d', $m), TermForm::SHORT),
            default => $ctx->locale->term(sprintf('month-%02d', $m)),
        };
    }

    private function season(int $s, ?string $form, Context $ctx): ?string
    {
        if ('numeric' === $form || 'numeric-leading-zeros' === $form) {
            return null;
        }

        return $ctx->locale->term(sprintf('season-%02d', $s));
    }

    private function day(int $d, ?string $form, int $month, Context $ctx): string
    {
        return match ($form ?? 'numeric') {
            'numeric-leading-zeros' => sprintf('%02d', $d),
            'ordinal' => 1 === $d || !$ctx->locale->limitDayOrdinalsToDay1()
                ? $ctx->locale->ordinal($d, $ctx->locale->gender(sprintf('month-%02d', $month)))
                : (string) $d,
            default => (string) $d,
        };
    }

    private function range(DateValue $v, array $parts, string $delimiter, Context $ctx): ?Out
    {
        $start = $v->start;
        $end = $v->end;
        $names = array_map(static fn (DatePart $p) => $p->name->value, $parts);

        // open range "2003–"
        if ($end === [null, null, null]) {
            $s = $this->single($start, $v->season, $parts, $delimiter, $ctx);
            $yearPart = $this->find($parts, 'year');

            return Out::of([$s, $yearPart?->rangeDelimiter ?? '–']);
        }

        // largest differing unit among the parts being rendered
        $largest = null;
        foreach (['year', 'month', 'day'] as $unit) {
            if (in_array($unit, $names, true) && $start[self::RANK[$unit]] !== $end[self::RANK[$unit]]) {
                $largest = $unit;
                break;
            }
        }
        if (null === $largest) {
            return $this->single($start, $v->season, $parts, $delimiter, $ctx);
        }
        $rangeDelimiter = $this->find($parts, $largest)?->rangeDelimiter ?? '–';

        if ('year' === $largest) {
            // "1998–1999a": the first year leaves the suffix to the last one
            $done = $ctx->yearSuffixDone;
            $ctx->yearSuffixDone = true;
            $a = $this->single($start, $v->season, $parts, $delimiter, $ctx, stripLastSuffix: true);
            $ctx->yearSuffixDone = $done;
            $b = $this->single($end, null, $parts, $delimiter, $ctx, stripFirstPrefix: true);

            return Out::of([$a, $rangeDelimiter, $b]);
        }

        // only the differing parts (month and day, or day) repeat around the delimiter
        $differing = array_keys(array_filter($parts, fn (DatePart $p) => self::RANK[$p->name->value] >= self::RANK[$largest]));
        $first = min($differing);
        $last = max($differing);
        $before = array_slice($parts, 0, $first);
        $middle = array_slice($parts, $first, $last - $first + 1);
        $after = array_slice($parts, $last + 1);

        $segments = [];
        if ([] !== $before) {
            $segments[] = $this->single($start, $v->season, $before, $delimiter, $ctx);
        }
        $a = $this->single($start, $v->season, $middle, $delimiter, $ctx, stripLastSuffix: true);
        $b = $this->single($end, null, $middle, $delimiter, $ctx, stripFirstPrefix: true);
        $segments[] = Out::of([$a, $rangeDelimiter, $b]);
        if ([] !== $after) {
            $segments[] = $this->single($start, $v->season, $after, $delimiter, $ctx);
        }

        return Out::of($segments, null, $delimiter);
    }

    private function find(array $parts, string $name): ?DatePart
    {
        foreach ($parts as $p) {
            if ($p->name->value === $name) {
                return $p;
            }
        }

        return null;
    }
}
