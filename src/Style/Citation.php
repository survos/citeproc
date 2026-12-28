<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\XmlMapper\Mapping\Child;
use Survos\XmlMapper\Mapping\Element;

#[Element('citation')]
final class Citation
{
    use InheritableNameOptions;

    #[Child] public private(set) Layout $layout;
    #[Child] public private(set) ?Sort $sort = null;
}
