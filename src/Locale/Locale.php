<?php

declare(strict_types=1);

namespace Survos\CiteProc\Locale;

use Survos\CiteProc\Style\Enum\DateForm;
use Survos\CiteProc\Style\Node\Date;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Child;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

/** One cs:locale: a locale file, or a locale override embedded in a style. */
#[Element('locale')]
final class Locale
{
    #[Attr('{http://www.w3.org/XML/1998/namespace}lang')] public private(set) ?string $lang = null;
    #[Child] public private(set) ?LocaleOptions $options = null;
    #[Child] public private(set) ?Terms $termList = null;
    /** @var list<Date> */
    #[Children([Date::class])] public private(set) array $dates = [];

    /** @var array<string, Term>|null */
    private ?array $termsByKey = null;

    /** @var array<string, Term> keyed by Term::key() */
    public array $terms {
        get {
            if (null === $this->termsByKey) {
                $this->termsByKey = [];
                foreach ($this->termList->terms ?? [] as $term) {
                    $this->termsByKey[$term->key()] = $term;
                }
            }

            return $this->termsByKey;
        }
    }

    public function date(DateForm $form): ?Date
    {
        return array_find($this->dates, static fn (Date $d) => $d->form === $form);
    }
}
