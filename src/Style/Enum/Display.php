<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum Display: string
{
    case BLOCK = 'block';
    case LEFT_MARGIN = 'left-margin';
    case RIGHT_INLINE = 'right-inline';
    case INDENT = 'indent';
}
