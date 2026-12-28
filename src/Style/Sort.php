<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('sort')]
final class Sort
{
    /** @var list<SortKey> applied in document order */
    #[Children([SortKey::class])] public private(set) array $keys = [];
}
