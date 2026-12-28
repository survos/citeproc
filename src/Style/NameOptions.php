<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Style\Enum\DelimiterBehavior;
use Survos\CiteProc\Style\Enum\NameAnd;
use Survos\CiteProc\Style\Enum\NameAsSortOrder;
use Survos\CiteProc\Style\Enum\NameForm;

/**
 * cs:name options. Every field is nullable so that options inherited from cs:style,
 * cs:citation and cs:bibliography (CSL 1.0.2 §Inheritable Name Options) can be layered
 * with merge(); resolve defaults via the accessor methods.
 */
final readonly class NameOptions
{
    public function __construct(
        public ?NameAnd $and = null,
        public ?string $delimiter = null,
        public ?DelimiterBehavior $delimiterPrecedesEtAl = null,
        public ?DelimiterBehavior $delimiterPrecedesLast = null,
        public ?int $etAlMin = null,
        public ?int $etAlUseFirst = null,
        public ?bool $etAlUseLast = null,
        public ?int $etAlSubsequentMin = null,
        public ?int $etAlSubsequentUseFirst = null,
        public ?NameForm $form = null,
        public ?bool $initialize = null,
        public ?string $initializeWith = null,
        public ?NameAsSortOrder $nameAsSortOrder = null,
        public ?string $sortSeparator = null,
    ) {
    }

    /** Values set on $override win. */
    public function merge(self $override): self
    {
        $args = [];
        foreach (get_object_vars($this) as $k => $v) {
            $args[$k] = $override->$k ?? $v;
        }

        return new self(...$args);
    }
}
