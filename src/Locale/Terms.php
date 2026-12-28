<?php

declare(strict_types=1);

namespace Survos\CiteProc\Locale;

use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('terms')]
final class Terms
{
    /** @var list<Term> */
    #[Children([Term::class])] public private(set) array $terms = [];
}
