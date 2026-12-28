<?php

declare(strict_types=1);

namespace Survos\CiteProc\Locale;

use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Element;

#[Element('style-options')]
final class LocaleOptions
{
    #[Attr('punctuation-in-quote')] public private(set) ?bool $punctuationInQuote = null;
    #[Attr('limit-day-ordinals-to-day-1')] public private(set) ?bool $limitDayOrdinalsToDay1 = null;
}
