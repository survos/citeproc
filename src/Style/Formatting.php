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

/** Affixes, font formatting, quotes, text-case and display shared by most rendering elements. */
final readonly class Formatting
{
    public function __construct(
        public string $prefix = '',
        public string $suffix = '',
        public ?FontStyle $fontStyle = null,
        public ?FontVariant $fontVariant = null,
        public ?FontWeight $fontWeight = null,
        public ?TextDecoration $textDecoration = null,
        public ?VerticalAlign $verticalAlign = null,
        public ?Display $display = null,
        public bool $quotes = false,
        public bool $stripPeriods = false,
        public ?TextCase $textCase = null,
    ) {
    }

    public static function none(): self
    {
        return new self();
    }

    public function isEmpty(): bool
    {
        return $this == self::none();
    }

    public function hasFont(): bool
    {
        return $this->fontStyle || $this->fontVariant || $this->fontWeight || $this->textDecoration || $this->verticalAlign;
    }

    public function withoutAffixes(): self
    {
        return new self(...['prefix' => '', 'suffix' => ''] + get_object_vars($this));
    }

    public function withPrefix(string $prefix): self
    {
        return new self(...['prefix' => $prefix] + get_object_vars($this));
    }

    public function withSuffix(string $suffix): self
    {
        return new self(...['suffix' => $suffix] + get_object_vars($this));
    }
}
