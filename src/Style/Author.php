<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\XmlMapper\Mapping\Element;
use Survos\XmlMapper\Mapping\TextChild;

#[Element('author')]
final class Author
{
    #[TextChild] public private(set) ?string $name = null;
    #[TextChild] public private(set) ?string $email = null;
    #[TextChild] public private(set) ?string $uri = null;
}
