<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\XmlMapper\Mapping\Child;
use Survos\XmlMapper\Mapping\Element;

/**
 * cs:style reduced to its metadata. It needs its own mapper: <name> inside cs:info is plain text,
 * while everywhere else it is the cs:name rendering element.
 */
#[Element('style')]
final class InfoDocument
{
    #[Child] public private(set) ?Info $info = null;
}
