<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\XmlMapper\Mapping\Children;
use Survos\XmlMapper\Mapping\Element;
use Survos\XmlMapper\Mapping\TextChild;

/** Style metadata. Read with StyleParser::parseInfo(). */
#[Element('info')]
final class Info
{
    #[TextChild] public private(set) ?string $id = null;
    #[TextChild] public private(set) ?string $title = null;
    #[TextChild('title-short')] public private(set) ?string $titleShort = null;
    #[TextChild] public private(set) ?string $updated = null;
    #[TextChild] public private(set) ?string $rights = null;
    /** @var list<Author> */
    #[Children([Author::class])] public private(set) array $authors = [];
}
