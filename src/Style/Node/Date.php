<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\Enum\DateForm;
use Survos\CiteProc\Style\Enum\DatePartsScope;
use Survos\CiteProc\Style\HasFormatting;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

/** cs:date, both in styles (with a variable) and in locales (the localized formats, with a form). */
#[Element('date')]
final class Date implements Node
{
    use HasFormatting;

    #[Attr] public private(set) string $variable = '';
    #[Attr] public private(set) ?DateForm $form = null;
    #[Attr('date-parts')] public private(set) DatePartsScope $scope = DatePartsScope::YEAR_MONTH_DAY;
    #[Attr] public private(set) string $delimiter = '';
    /** @var list<DatePart> */
    #[Children([DatePart::class])] public private(set) array $parts = [];
}
