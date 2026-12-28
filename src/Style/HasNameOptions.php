<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Style\Enum\DelimiterBehavior;
use Survos\CiteProc\Style\Enum\NameAnd;
use Survos\CiteProc\Style\Enum\NameAsSortOrder;
use Survos\CiteProc\Style\Enum\NameForm;
use Survos\XmlMapper\Mapping\Attr;

/** Name attributes that mean the same on cs:name and on the elements it inherits from. */
trait HasNameOptions
{
    #[Attr] public private(set) ?NameAnd $and = null;
    #[Attr('delimiter-precedes-et-al')] public private(set) ?DelimiterBehavior $delimiterPrecedesEtAl = null;
    #[Attr('delimiter-precedes-last')] public private(set) ?DelimiterBehavior $delimiterPrecedesLast = null;
    #[Attr('et-al-min')] public private(set) ?int $etAlMin = null;
    #[Attr('et-al-use-first')] public private(set) ?int $etAlUseFirst = null;
    #[Attr('et-al-use-last')] public private(set) ?bool $etAlUseLast = null;
    #[Attr('et-al-subsequent-min')] public private(set) ?int $etAlSubsequentMin = null;
    #[Attr('et-al-subsequent-use-first')] public private(set) ?int $etAlSubsequentUseFirst = null;
    #[Attr] public private(set) ?bool $initialize = null;
    #[Attr('initialize-with')] public private(set) ?string $initializeWith = null;
    #[Attr('name-as-sort-order')] public private(set) ?NameAsSortOrder $nameAsSortOrder = null;
    #[Attr('sort-separator')] public private(set) ?string $sortSeparator = null;

    private function buildNameOptions(?string $delimiter, ?NameForm $form): NameOptions
    {
        return new NameOptions(
            $this->and, $delimiter, $this->delimiterPrecedesEtAl, $this->delimiterPrecedesLast, $this->etAlMin,
            $this->etAlUseFirst, $this->etAlUseLast, $this->etAlSubsequentMin, $this->etAlSubsequentUseFirst, $form,
            $this->initialize, $this->initializeWith, $this->nameAsSortOrder, $this->sortSeparator,
        );
    }
}
