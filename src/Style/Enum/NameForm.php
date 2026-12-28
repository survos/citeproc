<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum NameForm: string
{
    case LONG = 'long';
    case SHORT = 'short';
    case COUNT = 'count';
}
