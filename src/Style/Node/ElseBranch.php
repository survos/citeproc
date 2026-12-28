<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('else')]
final class ElseBranch implements Branch
{
    /** @var list<Node> in document order */
    #[Children(Node::ALL)] public private(set) array $nodes = [];
}
