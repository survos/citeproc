<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum PageRangeFormat: string
{
    case CHICAGO = 'chicago';
    case CHICAGO_15 = 'chicago-15';
    case CHICAGO_16 = 'chicago-16';
    case EXPANDED = 'expanded';
    case MINIMAL = 'minimal';
    case MINIMAL_TWO = 'minimal-two';
}
