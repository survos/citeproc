<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\Enum\DatePartName;
use Survos\CiteProc\Style\HasFormatting;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Element;

#[Element('date-part')]
final class DatePart
{
    use HasFormatting;

    #[Attr] public private(set) DatePartName $name = DatePartName::YEAR;
    #[Attr] public private(set) ?string $form = null;
    #[Attr('range-delimiter')] public private(set) ?string $rangeDelimiter = null;

    /** Apply a style's date-part onto this localized one; affixes stay localized. */
    public function overriddenBy(self $o): self
    {
        $merged = clone $this;
        foreach (['form', 'rangeDelimiter', 'fontStyle', 'fontVariant', 'fontWeight', 'textDecoration', 'verticalAlign', 'textCase'] as $p) {
            $merged->$p = $o->$p ?? $this->$p;
        }
        $merged->stripPeriods = $o->stripPeriods || $this->stripPeriods;

        return $merged;
    }
}
