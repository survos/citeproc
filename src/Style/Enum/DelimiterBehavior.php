<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum DelimiterBehavior: string
{
    case CONTEXTUAL = 'contextual';
    case AFTER_INVERTED_NAME = 'after-inverted-name';
    case ALWAYS = 'always';
    case NEVER = 'never';
}
