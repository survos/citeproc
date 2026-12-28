<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Style\Enum\Display;
use Survos\CiteProc\Style\Enum\FontStyle;
use Survos\CiteProc\Style\Enum\FontVariant;
use Survos\CiteProc\Style\Enum\FontWeight;
use Survos\CiteProc\Style\Enum\TextCase;
use Survos\CiteProc\Style\Enum\TextDecoration;
use Survos\CiteProc\Style\Enum\VerticalAlign;
use Survos\XmlMapper\Mapping\Attr;

/** The affix, font, quotes, text-case and display attributes shared by most rendering elements. */
trait HasFormatting
{
    #[Attr] public private(set) string $prefix = '';
    #[Attr] public private(set) string $suffix = '';
    #[Attr('font-style')] public private(set) ?FontStyle $fontStyle = null;
    #[Attr('font-variant')] public private(set) ?FontVariant $fontVariant = null;
    #[Attr('font-weight')] public private(set) ?FontWeight $fontWeight = null;
    #[Attr('text-decoration')] public private(set) ?TextDecoration $textDecoration = null;
    #[Attr('vertical-align')] public private(set) ?VerticalAlign $verticalAlign = null;
    #[Attr] public private(set) ?Display $display = null;
    #[Attr] public private(set) bool $quotes = false;
    #[Attr('strip-periods')] public private(set) bool $stripPeriods = false;
    #[Attr('text-case')] public private(set) ?TextCase $textCase = null;

    public Formatting $formatting {
        get => new Formatting(
            $this->prefix, $this->suffix, $this->fontStyle, $this->fontVariant, $this->fontWeight,
            $this->textDecoration, $this->verticalAlign, $this->display, $this->quotes, $this->stripPeriods, $this->textCase,
        );
    }
}
