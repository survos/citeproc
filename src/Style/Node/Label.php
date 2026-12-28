<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\Enum\Plural;
use Survos\CiteProc\Style\Enum\TermForm;
use Survos\CiteProc\Style\HasFormatting;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Element;

#[Element('label')]
final class Label implements Node
{
    use HasFormatting;

    #[Attr] public private(set) ?string $variable = null;
    #[Attr] public private(set) TermForm $form = TermForm::LONG;
    #[Attr] public private(set) Plural $plural = Plural::CONTEXTUAL;
}
