<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum TextCase: string
{
    case LOWERCASE = 'lowercase';
    case UPPERCASE = 'uppercase';
    case CAPITALIZE_FIRST = 'capitalize-first';
    case CAPITALIZE_ALL = 'capitalize-all';
    case SENTENCE = 'sentence';
    case TITLE = 'title';
}
