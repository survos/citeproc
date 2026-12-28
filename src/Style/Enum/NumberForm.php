<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum NumberForm: string
{
    case NUMERIC = 'numeric';
    case ORDINAL = 'ordinal';
    case LONG_ORDINAL = 'long-ordinal';
    case ROMAN = 'roman';
}
