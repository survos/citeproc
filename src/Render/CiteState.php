<?php

declare(strict_types=1);

namespace Survos\CiteProc\Render;

/** What disambiguation decided for one item. Name lists are numbered in the order the cite renders them. */
final class CiteState
{
    /** @var array<int, int> name list => names to show at least, overriding et-al-use-first */
    public array $names = [];
    /** @var array<int, array<int, int>> name list => name => given-name level (see NamesRenderer::expand()) */
    public array $given = [];
    /** how many cs:if disambiguate="true" conditions test true, in document order */
    public int $conditions = 0;
    public ?string $yearSuffix = null;
    /** append the suffix to the first rendered year, because the style has no year-suffix variable of its own */
    public bool $implicitSuffix = false;
}
