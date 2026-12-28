<?php

declare(strict_types=1);

namespace Survos\CiteProc\Locale;

use Survos\XmlMapper\Mapping\Element;
use Survos\XmlMapper\Mapping\MixedContent;

#[Element('multiple')]
final class Multiple
{
    /** @var list<string> whitespace is significant: French quotes carry no-break spaces */
    #[MixedContent(preserveWhitespace: true)] public private(set) array $content = [];

    public string $text {
        get => implode('', $this->content);
    }
}
