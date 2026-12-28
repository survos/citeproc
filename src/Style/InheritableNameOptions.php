<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Style\Enum\NameForm;
use Survos\XmlMapper\Mapping\Attr;

/** CSL 1.0.2 §Inheritable Name Options, as set on cs:style, cs:citation and cs:bibliography. */
trait InheritableNameOptions
{
    use HasNameOptions;

    #[Attr('name-delimiter')] public private(set) ?string $nameDelimiter = null;
    #[Attr('name-form')] public private(set) ?NameForm $nameForm = null;
    #[Attr('names-delimiter')] public private(set) ?string $namesDelimiter = null;

    public NameOptions $nameOptions {
        get => $this->buildNameOptions($this->nameDelimiter, $this->nameForm);
    }
}
