<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Locale\Locale;
use Survos\CiteProc\Style\Enum\DemoteParticle;
use Survos\CiteProc\Style\Enum\PageRangeFormat;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Child;
use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;

#[Element('style')]
final class Style
{
    use InheritableNameOptions;

    #[Attr] public private(set) string $version = '1.0';
    /** in-text or note */
    #[Attr] public private(set) string $class = 'in-text';
    #[Attr('default-locale')] public private(set) ?string $defaultLocale = null;
    #[Attr('demote-non-dropping-particle')] public private(set) DemoteParticle $demoteNonDroppingParticle = DemoteParticle::DISPLAY_AND_SORT;
    #[Attr('initialize-with-hyphen')] public private(set) bool $initializeWithHyphen = true;
    #[Attr('page-range-format')] public private(set) ?PageRangeFormat $pageRangeFormat = null;
    /** @var list<Locale> overrides embedded in the style */
    #[Children([Locale::class])] public private(set) array $locales = [];
    /** @var list<Macro> */
    #[Children([Macro::class])] public private(set) array $macros = [];
    #[Child] public private(set) ?Citation $citation = null;
    #[Child] public private(set) ?Bibliography $bibliography = null;

    /** @var array<string, Macro>|null */
    private ?array $macrosByName = null;

    public function macro(string $name): ?Macro
    {
        $this->macrosByName ??= array_column($this->macros, null, 'name');

        return $this->macrosByName[$name] ?? null;
    }
}
