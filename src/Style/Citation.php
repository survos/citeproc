<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Style\Enum\GivennameRule;
use Survos\XmlMapper\Mapping\Attr;
use Survos\XmlMapper\Mapping\Child;
use Survos\XmlMapper\Mapping\Element;

#[Element('citation')]
final class Citation
{
    use InheritableNameOptions;

    #[Child] public private(set) Layout $layout;
    #[Child] public private(set) ?Sort $sort = null;
    #[Attr('disambiguate-add-names')] public private(set) bool $disambiguateAddNames = false;
    #[Attr('disambiguate-add-givenname')] public private(set) bool $disambiguateAddGivenname = false;
    #[Attr('givenname-disambiguation-rule')] public private(set) GivennameRule $givennameRule = GivennameRule::BY_CITE;
    #[Attr('disambiguate-add-year-suffix')] public private(set) bool $disambiguateAddYearSuffix = false;
}
