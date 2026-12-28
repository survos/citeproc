<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum TermForm: string
{
    case LONG = 'long';
    case SHORT = 'short';
    case VERB = 'verb';
    case VERB_SHORT = 'verb-short';
    case SYMBOL = 'symbol';
}
