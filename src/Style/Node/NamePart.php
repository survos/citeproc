<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\HasFormatting;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Element;

#[Element('name-part')]
final class NamePart
{
    use HasFormatting;

    #[Attr] public private(set) string $name = 'family';
}
