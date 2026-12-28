<?php

declare(strict_types=1);

namespace Survos\CiteProc\Locale;

use Survos\CiteProc\Style\Enum\DateForm;
use Survos\CiteProc\Style\Enum\TermForm;
use Survos\CiteProc\Style\Node\Date;
use Survos\CiteProc\Style\Style;

/**
 * The locale in effect for a render: style-embedded locales and locale files merged in
 * CSL 1.0.2 §Locale Fallback order, highest priority first.
 */
final readonly class LocaleChain
{
    /** @param list<Locale> $chain */
    public function __construct(
        public string $lang,
        public array $chain,
    ) {
    }

    public static function for(Style $style, ?string $lang = null, ?LocaleRepository $repo = null): self
    {
        $repo ??= LocaleRepository::default();
        $lang = $repo->normalize($lang ?? $style->defaultLocale ?? 'en-US');
        $base = strtolower(explode('-', $lang)[0]);

        $byLang = static fn (?string $l) => array_values(array_filter(
            $style->locales,
            static fn (Locale $x) => $x->lang === $l,
        ));
        $styleLocales = [...$byLang($lang)];
        if ($base !== $lang) {
            $styleLocales = [...$styleLocales, ...$byLang($base)];
        }
        $styleLocales = [...$styleLocales, ...$byLang(null)];

        $files = [];
        foreach (array_unique([$lang, $repo->primaryDialect($base), 'en-US']) as $l) {
            if (null !== $l && ($file = $repo->load($l)) !== null) {
                $files[] = $file;
            }
        }

        return new self($lang, [...$styleLocales, ...$files]);
    }

    /** Find a term, falling back across forms (verb-short → verb → long, symbol → short → long). */
    public function find(string $name, TermForm $form = TermForm::LONG, ?string $genderForm = null): ?Term
    {
        foreach (self::formFallback($form) as $f) {
            foreach ($this->chain as $locale) {
                if (null !== $genderForm && isset($locale->terms[Term::keyFor($name, $f, $genderForm)])) {
                    return $locale->terms[Term::keyFor($name, $f, $genderForm)];
                }
                if (isset($locale->terms[Term::keyFor($name, $f)])) {
                    return $locale->terms[Term::keyFor($name, $f)];
                }
            }
        }

        return null;
    }

    public function term(string $name, TermForm $form = TermForm::LONG, bool $plural = false): ?string
    {
        $t = $this->find($name, $form);

        return null === $t ? null : ($plural ? $t->multiple : $t->single);
    }

    public function date(DateForm $form): ?Date
    {
        foreach ($this->chain as $locale) {
            if ($d = $locale->date($form)) {
                return $d;
            }
        }

        return null;
    }

    public function punctuationInQuote(): bool
    {
        return array_find($this->chain, static fn (Locale $l) => null !== $l->options?->punctuationInQuote)?->options->punctuationInQuote ?? false;
    }

    public function limitDayOrdinalsToDay1(): bool
    {
        return array_find($this->chain, static fn (Locale $l) => null !== $l->options?->limitDayOrdinalsToDay1)?->options->limitDayOrdinalsToDay1 ?? false;
    }

    /** Gender of a term (for gendered ordinals), e.g. "edition" is feminine in French. */
    public function gender(string $termName): ?string
    {
        return $this->find($termName)?->gender;
    }

    /** CSL 1.0.2 ordinal suffix for $n; ordinal terms are redefined as a set by the first locale that has any. */
    public function ordinal(int $n, ?string $gender = null): string
    {
        $locale = $this->ordinalLocale();
        if (null === $locale) {
            return (string) $n;
        }
        $pick = static function (string $name) use ($locale, $gender): ?Term {
            if (null !== $gender && isset($locale->terms[Term::keyFor($name, TermForm::LONG, $gender)])) {
                return $locale->terms[Term::keyFor($name, TermForm::LONG, $gender)];
            }

            return $locale->terms[Term::keyFor($name, TermForm::LONG)] ?? null;
        };

        // two-digit terms (ordinal-10..99) first, then one-digit (ordinal-00..09)
        $abs = abs($n);
        $two = sprintf('ordinal-%02d', $abs % 100);
        if ($abs % 100 >= 10 && ($t = $pick($two)) !== null) {
            if ('whole-number' !== $t->match || $abs === $abs % 100) {
                return $n.$t->single;
            }
        }
        $one = sprintf('ordinal-%02d', $abs % 10);
        if (($t = $pick($one)) !== null) {
            $ok = match ($t->match ?? 'last-digit') {
                'whole-number' => $abs === $abs % 10,
                'last-two-digits' => $abs % 100 === $abs % 10,
                default => true,
            };
            if ($ok) {
                return $n.$t->single;
            }
        }
        $t = $pick('ordinal');

        return $n.($t?->single ?? '');
    }

    public function longOrdinal(int $n, ?string $gender = null): string
    {
        if ($n >= 1 && $n <= 10) {
            $name = sprintf('long-ordinal-%02d', $n);
            foreach ($this->chain as $locale) {
                $t = (null !== $gender ? $locale->terms[Term::keyFor($name, TermForm::LONG, $gender)] ?? null : null)
                    ?? $locale->terms[Term::keyFor($name, TermForm::LONG)] ?? null;
                if (null !== $t) {
                    return $t->single;
                }
            }
        }

        return $this->ordinal($n, $gender);
    }

    private function ordinalLocale(): ?Locale
    {
        foreach ($this->chain as $locale) {
            foreach ($locale->terms as $t) {
                if ('ordinal' === $t->name || str_starts_with($t->name, 'ordinal-')) {
                    return $locale;
                }
            }
        }

        return null;
    }

    /** @return list<TermForm> */
    private static function formFallback(TermForm $form): array
    {
        return match ($form) {
            TermForm::VERB_SHORT => [TermForm::VERB_SHORT, TermForm::VERB, TermForm::LONG],
            TermForm::SYMBOL => [TermForm::SYMBOL, TermForm::SHORT, TermForm::LONG],
            TermForm::SHORT => [TermForm::SHORT, TermForm::LONG],
            TermForm::VERB => [TermForm::VERB, TermForm::LONG],
            TermForm::LONG => [TermForm::LONG],
        };
    }
}
