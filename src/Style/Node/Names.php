<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;

use Survos\CiteProc\Style\HasFormatting;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('names')]
final class Names implements Node
{
    use HasFormatting;

    /** @var list<string> */
    #[Attr('variable', list: true)] public private(set) array $variables = [];
    #[Attr] public private(set) ?string $delimiter = null;
    /** @var list<Name|EtAl|Label|Substitute> in document order: a label before cs:name renders before the names */
    #[Children([Name::class, EtAl::class, Label::class, Substitute::class])] public private(set) array $children = [];

    public function name(): ?Name
    {
        return $this->first(Name::class);
    }

    public function etAl(): ?EtAl
    {
        return $this->first(EtAl::class);
    }

    public function label(): ?Label
    {
        return $this->first(Label::class);
    }

    public function substitute(): ?Substitute
    {
        return $this->first(Substitute::class);
    }

    public function labelBeforeName(): bool
    {
        foreach ($this->children as $c) {
            if ($c instanceof Label) {
                return true;
            }
            if ($c instanceof Name) {
                return false;
            }
        }

        return false;
    }

    /** @template T @param class-string<T> $class @return T|null */
    private function first(string $class): ?object
    {
        foreach ($this->children as $c) {
            if ($c instanceof $class) {
                return $c;
            }
        }

        return null;
    }
}
