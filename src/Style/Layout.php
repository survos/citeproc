<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Style\Node\Node;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('layout')]
final class Layout
{
    use HasFormatting;

    /** @var list<Node> in document order */
    #[Children(Node::ALL)] public private(set) array $children = [];
    #[Attr] public private(set) string $delimiter = '';
}
