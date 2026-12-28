<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style\Enum;

/** givenname-disambiguation-rule: which names may expand, and how far. */
enum GivennameRule: string
{
    case ALL_NAMES = 'all-names';
    case ALL_NAMES_WITH_INITIALS = 'all-names-with-initials';
    case PRIMARY_NAME = 'primary-name';
    case PRIMARY_NAME_WITH_INITIALS = 'primary-name-with-initials';
    case BY_CITE = 'by-cite';

    public function primaryOnly(): bool
    {
        return self::PRIMARY_NAME === $this || self::PRIMARY_NAME_WITH_INITIALS === $this;
    }

    public function initialsOnly(): bool
    {
        return self::ALL_NAMES_WITH_INITIALS === $this || self::PRIMARY_NAME_WITH_INITIALS === $this;
    }
}
