<?php

declare(strict_types=1);

namespace Survos\CiteProc\Data;

/**
 * A CSL date: one date or a range of two, each [year, month, day] with nulls for missing parts.
 * Accepts CSL-JSON 1.0 ({"date-parts": [[y,m,d],[y,m,d]], season, circa, literal, raw}) and
 * the CSL 1.1 draft forms (an EDTF string, or {"start": ..., "end": ...}).
 */
final readonly class DateValue
{
    /**
     * @param array{?int,?int,?int}      $start
     * @param array{?int,?int,?int}|null $end   null for a single date; [null,null,null] for an open range
     */
    public function __construct(
        public array $start,
        public ?array $end = null,
        public ?int $season = null,
        public bool $circa = false,
        public string $literal = '',
    ) {
    }

    public static function from(mixed $v): ?self
    {
        if (null === $v || '' === $v || [] === $v) {
            return null;
        }
        if (is_string($v)) {
            return self::parseEdtf($v) ?? self::parseRaw($v) ?? new self([null, null, null], literal: $v);
        }
        if (!is_array($v)) {
            return null;
        }
        $circa = !empty($v['circa']);
        $season = isset($v['season']) && is_numeric($v['season']) ? (int) $v['season'] : null;

        if (isset($v['date-parts']) && is_array($v['date-parts']) && [] !== $v['date-parts'] && is_array($v['date-parts'][0] ?? null)) {
            $start = self::parts($v['date-parts'][0]);
            $end = isset($v['date-parts'][1]) && is_array($v['date-parts'][1]) ? self::parts($v['date-parts'][1]) : null;
            if (null === $start[0] && null === $start[1]) {
                if (!empty($v['literal'])) {
                    return new self([null, null, null], literal: (string) $v['literal']);
                }
                if (!empty($v['raw'])) {
                    return self::from((string) $v['raw']);
                }

                return null;
            }
            [$start, $season] = self::seasonFromMonth($start, $season);
            if (null !== $end) {
                [$end] = self::seasonFromMonth($end, null);
                if ($end === $start) {
                    $end = null;
                }
            }

            return new self($start, $end, $season, $circa);
        }
        if (isset($v['start'])) { // CSL 1.1 draft range object
            $s = self::from($v['start']);
            $e = isset($v['end']) ? self::from($v['end']) : null;

            return null === $s ? null : new self($s->start, $e?->start ?? [null, null, null], $s->season, $circa || $s->circa);
        }
        if (!empty($v['literal'])) {
            return new self([null, null, null], literal: (string) $v['literal']);
        }
        if (!empty($v['raw'])) {
            $d = self::from((string) $v['raw']);

            return null === $d ? null : new self($d->start, $d->end, $season ?? $d->season, $circa || $d->circa, $d->literal);
        }

        return null;
    }

    public function isLiteral(): bool
    {
        return '' !== $this->literal;
    }

    public function isRange(): bool
    {
        return null !== $this->end;
    }

    public function year(): ?int
    {
        return $this->start[0];
    }

    /** Sortable key, e.g. "2003-08-01" with zeros for missing parts; ranges append the end date. */
    public function sortKey(): string
    {
        $k = static fn (array $d) => sprintf('%05d%02d%02d', ($d[0] ?? 0) + 10000, $d[1] ?? 0, $d[2] ?? 0);

        return $k($this->start).(null !== $this->end ? '-'.$k($this->end) : '');
    }

    /** @return array{?int,?int,?int} */
    private static function parts(array $p): array
    {
        $year = isset($p[0]) && is_numeric($p[0]) ? (int) $p[0] : null;
        $month = isset($p[1]) && is_numeric($p[1]) && (int) $p[1] > 0 ? (int) $p[1] : null;
        $day = isset($p[2]) && is_numeric($p[2]) && (int) $p[2] > 0 ? (int) $p[2] : null;
        if (0 === $year && null === $month) {
            $year = null;
        }

        return [$year, $month, null === $month ? null : $day];
    }

    /** Months 13–16 (and 21–24) encode seasons. */
    private static function seasonFromMonth(array $d, ?int $season): array
    {
        if (null !== $d[1] && $d[1] >= 13 && $d[1] <= 24) {
            $season ??= ($d[1] - 13) % 4 + 1;
            if ($d[1] >= 21) {
                $season = $d[1] - 20;
            }
            $d[1] = null;
            $d[2] = null;
        }

        return [$d, $season];
    }

    /** EDTF level 0/1 subset: 2003, 2003-08, 2003-08-01, ranges with "/", "?"/"~" for uncertain. */
    private static function parseEdtf(string $s): ?self
    {
        $s = trim($s);
        $one = '(-?\d{4})(?:-(\d{2})(?:-(\d{2}))?)?([?~%]?)';
        if (1 !== preg_match("#^$one(?:/(?:$one|\.\.)?)?$#", $s, $m)) {
            return null;
        }
        $start = [(int) $m[1], isset($m[2]) && '' !== $m[2] ? (int) $m[2] : null, isset($m[3]) && '' !== $m[3] ? (int) $m[3] : null];
        $circa = ($m[4] ?? '') !== '';
        $end = null;
        if (str_contains($s, '/')) {
            $end = isset($m[5]) && '' !== $m[5]
                ? [(int) $m[5], isset($m[6]) && '' !== $m[6] ? (int) $m[6] : null, isset($m[7]) && '' !== $m[7] ? (int) $m[7] : null]
                : [null, null, null];
        }
        [$start, $season] = self::seasonFromMonth($start, null);

        return new self($start, $end, $season, $circa);
    }

    /** Loose "raw" dates: "June 1, 1965", "1965/1966". */
    private static function parseRaw(string $s): ?self
    {
        if (preg_match('/^\s*(\d{4})\s*[\/–-]\s*(\d{4})\s*$/u', $s, $m)) {
            return new self([(int) $m[1], null, null], [(int) $m[2], null, null]);
        }
        $ts = date_parse($s);
        if (false !== $ts['year'] && 0 === $ts['error_count']) {
            return new self([$ts['year'], $ts['month'] ?: null, $ts['month'] ? ($ts['day'] ?: null) : null]);
        }
        if (preg_match('/^\s*(\d{4})\s*$/', $s, $m)) {
            return new self([(int) $m[1], null, null]);
        }

        return null;
    }
}
