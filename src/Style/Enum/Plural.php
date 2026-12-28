<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum Plural: string
{
    case CONTEXTUAL = 'contextual';
    case ALWAYS = 'always';
    case NEVER = 'never';
}
