<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

enum Mode: string
{
    case CITATION = 'citation';
    case BIBLIOGRAPHY = 'bibliography';
}
