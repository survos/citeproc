<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\Enum\MatchMode;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('if')]
class IfBranch implements Branch
{
    /** @var list<Node> in document order */
    #[Children(Node::ALL)] public protected(set) array $nodes = [];
    #[Attr] public protected(set) MatchMode $match = MatchMode::ALL;
    /** @var list<string> */
    #[Attr(list: true)] public protected(set) array $type = [];
    /** @var list<string> */
    #[Attr(list: true)] public protected(set) array $variable = [];
    /** @var list<string> */
    #[Attr('is-numeric', list: true)] public protected(set) array $isNumeric = [];
    /** @var list<string> */
    #[Attr('is-uncertain-date', list: true)] public protected(set) array $isUncertainDate = [];
    /** @var list<string> */
    #[Attr(list: true)] public protected(set) array $locator = [];
    /** @var list<string> */
    #[Attr(list: true)] public protected(set) array $position = [];
    #[Attr] public protected(set) ?bool $disambiguate = null;
}
