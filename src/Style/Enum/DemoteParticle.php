<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum DemoteParticle: string
{
    case NEVER = 'never';
    case SORT_ONLY = 'sort-only';
    case DISPLAY_AND_SORT = 'display-and-sort';
}
