<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Node;


interface Branch
{
    /** @var list<Node> */
    public array $nodes { get; }
}
