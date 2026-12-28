<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum NameAnd: string
{
    case TEXT = 'text';
    case SYMBOL = 'symbol';
    /** CSL 1.1 draft: cancels an inherited "and" */
    case NONE = 'none';
}
