<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\Enum\NumberForm;
use Survos\CiteProc\Style\HasFormatting;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Element;

#[Element('number')]
final class Number implements Node
{
    use HasFormatting;

    #[Attr] public private(set) string $variable = '';
    #[Attr] public private(set) NumberForm $form = NumberForm::NUMERIC;
}
