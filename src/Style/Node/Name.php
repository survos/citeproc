<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\Enum\NameForm;
use Survos\CiteProc\Style\HasFormatting;
use Survos\CiteProc\Style\HasNameOptions;
use Survos\CiteProc\Style\NameOptions;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('name')]
final class Name
{
    use HasFormatting;
    use HasNameOptions;

    #[Attr] public private(set) ?string $delimiter = null;
    #[Attr] public private(set) ?NameForm $form = null;
    /** @var list<NamePart> */
    #[Children([NamePart::class])] public private(set) array $parts = [];

    public NameOptions $options {
        get => $this->buildNameOptions($this->delimiter, $this->form);
    }

    public function part(string $name): ?NamePart
    {
        return array_find($this->parts, static fn (NamePart $p) => $p->name === $name);
    }
}
