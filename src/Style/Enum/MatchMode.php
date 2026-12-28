<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum MatchMode: string
{
    case ALL = 'all';
    case ANY = 'any';
    case NONE = 'none';
}
