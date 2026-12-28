<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;


/** A rendering element: can appear in layout, group, macro, choose branches or substitute. */
interface Node
{
    /** @var list<class-string<Node>> */
    public const array ALL = [
        Text::class, Group::class, Choose::class, Names::class, Date::class, Number::class, Label::class,
    ];
}
