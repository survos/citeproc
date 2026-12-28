<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Child;
use Survos\XmlMapper\Mapping\Element;

#[Element('bibliography')]
final class Bibliography
{
    use InheritableNameOptions;

    #[Child] public private(set) Layout $layout;
    #[Child] public private(set) ?Sort $sort = null;
    #[Attr('second-field-align')] public private(set) ?string $secondFieldAlign = null;
}
