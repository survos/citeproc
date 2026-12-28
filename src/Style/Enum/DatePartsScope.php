<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

enum DatePartsScope: string
{
    case YEAR_MONTH_DAY = 'year-month-day';
    case YEAR_MONTH = 'year-month';
    case YEAR = 'year';
}
