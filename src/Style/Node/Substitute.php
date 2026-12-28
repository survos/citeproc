<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('substitute')]
final class Substitute
{
    /** @var list<Node> tried in document order; the first non-empty one wins */
    #[Children(Node::ALL)] public private(set) array $children = [];
}
