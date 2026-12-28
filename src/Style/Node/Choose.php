<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('choose')]
final class Choose implements Node
{
    /** @var list<Branch> if, else-if..., else: tested in document order */
    #[Children([IfBranch::class, ElseIfBranch::class, ElseBranch::class])] public private(set) array $branches = [];
}
