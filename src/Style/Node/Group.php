<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\HasFormatting;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('group')]
final class Group implements Node
{
    use HasFormatting;

    /** @var list<Node> in document order */
    #[Children(Node::ALL)] public private(set) array $children = [];
    #[Attr] public private(set) string $delimiter = '';
}
