<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Style\Enum\SortDirection;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Element;

#[Element('key')]
final class SortKey
{
    #[Attr] public private(set) ?string $variable = null;
    #[Attr] public private(set) ?string $macro = null;
    #[Attr('sort')] public private(set) SortDirection $direction = SortDirection::ASCENDING;
    #[Attr('names-min')] public private(set) ?int $namesMin = null;
    #[Attr('names-use-first')] public private(set) ?int $namesUseFirst = null;
    #[Attr('names-use-last')] public private(set) ?bool $namesUseLast = null;
}
