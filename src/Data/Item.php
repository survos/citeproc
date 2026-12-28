<?php

declare(strict_types=1);

namespace Survos\CiteProc\Data;

/** One CSL-JSON item (CSL 1.0.2 data model; CSL 1.1 draft date and name forms are accepted). */
final class Item
{
    public const array NAME_VARIABLES = [
        'author', 'chair', 'collection-editor', 'compiler', 'composer', 'container-author', 'contributor',
        'curator', 'director', 'editor', 'editorial-director', 'editor-translator', 'executive-producer',
        'guest', 'host', 'illustrator', 'interviewer', 'narrator', 'organizer', 'original-author',
        'performer', 'producer', 'recipient', 'reviewed-author', 'script-writer', 'series-creator',
        'translator', 'editortranslator',
    ];

    public const array DATE_VARIABLES = [
        'accessed', 'available-date', 'event-date', 'issued', 'original-date', 'submitted',
    ];

    /** @var array<string, list<Name>> */
    private array $names = [];
    /** @var array<string, ?DateValue> */
    private array $dates = [];

    /** @param array<string,mixed> $data */
    public function __construct(public readonly array $data)
    {
    }

    public function id(): string
    {
        return (string) ($this->data['id'] ?? '');
    }

    public function type(): string
    {
        return (string) ($this->data['type'] ?? '');
    }

    /** Raw value with legacy aliases (shortTitle, journalAbbreviation). */
    public function raw(string $variable): mixed
    {
        $v = $this->data[$variable] ?? null;
        if (null === $v || '' === $v) {
            $v = match ($variable) {
                'title-short' => $this->data['shortTitle'] ?? null,
                'container-title-short' => $this->data['journalAbbreviation'] ?? null,
                default => null,
            };
        }

        return $v;
    }

    public function string(string $variable): ?string
    {
        $v = $this->raw($variable);
        if (is_int($v) || is_float($v)) {
            return (string) $v;
        }

        return is_string($v) && '' !== trim($v) ? $v : null;
    }

    public function has(string $variable): bool
    {
        if (in_array($variable, self::NAME_VARIABLES, true)) {
            return [] !== $this->names($variable);
        }
        if (in_array($variable, self::DATE_VARIABLES, true)) {
            return null !== $this->date($variable);
        }

        return null !== $this->string($variable);
    }

    /** @return list<Name> */
    public function names(string $variable): array
    {
        if (!array_key_exists($variable, $this->names)) {
            $raw = $this->data[$variable] ?? [];
            $this->names[$variable] = is_array($raw)
                ? array_values(array_filter(array_map(Name::fromArray(...), array_filter($raw, 'is_array'))))
                : [];
        }

        return $this->names[$variable];
    }

    public function date(string $variable): ?DateValue
    {
        if (!array_key_exists($variable, $this->dates)) {
            $this->dates[$variable] = DateValue::from($this->data[$variable] ?? null);
        }

        return $this->dates[$variable];
    }
}
