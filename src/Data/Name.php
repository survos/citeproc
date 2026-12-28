<?php

declare(strict_types=1);

namespace Survos\CiteProc\Data;

/** A CSL-JSON name, with particles parsed out of family/given when not given explicitly. */
final readonly class Name
{
    public function __construct(
        public string $family = '',
        public string $given = '',
        public string $droppingParticle = '',
        public string $nonDroppingParticle = '',
        public string $suffix = '',
        public string $literal = '',
        public bool $commaSuffix = false,
        public bool $staticOrdering = false,
        public bool $parseNames = true,
    ) {
    }

    /** @param array<string,mixed> $a */
    public static function fromArray(array $a): ?self
    {
        $s = static fn (string $k): string => isset($a[$k]) && is_scalar($a[$k]) ? trim((string) $a[$k]) : '';
        $n = new self(
            family: $s('family'),
            given: $s('given'),
            droppingParticle: $s('dropping-particle'),
            nonDroppingParticle: $s('non-dropping-particle'),
            suffix: $s('suffix'),
            literal: $s('literal'),
            commaSuffix: !empty($a['comma-suffix']),
            staticOrdering: !empty($a['static-ordering']),
            parseNames: !isset($a['parse-names']) || ($a['parse-names'] !== false && $a['parse-names'] !== 'false'),
        );
        if ($n->family === '' && $n->given === '' && $n->literal === '') {
            return null;
        }
        return $n->parseNames ? $n->parsed() : $n;
    }

    /** citeproc-js-compatible particle parsing ("van Gogh", "Willem de" → particles). */
    private function parsed(): self
    {
        $family = $this->family;
        $given = $this->given;
        $ndp = $this->nonDroppingParticle;
        $dp = $this->droppingParticle;
        $suffix = $this->suffix;
        $commaSuffix = $this->commaSuffix;

        if ($ndp === '' && $family !== '' && preg_match('/^((?:[\p{Ll}][\p{Ll}\'’]*[\s\'’\-]+)+|(?:[\p{Ll}][\'’]))(\S.*)$/u', $family, $m)) {
            // "de la Fontaine" → ndp "de la", family "Fontaine"; "d'Alembert" → ndp "d'"
            $ndp = rtrim($m[1]);
            if (preg_match('/[\'’\-]$/u', $m[1])) {
                $ndp = $m[1];
            }
            $family = $m[2];
        }
        if ($dp === '' && $given !== '' && preg_match('/^(.*\S)\s+((?:[\p{Ll}][\p{Ll}\'’]*\s*)+)$/u', $given, $m)) {
            // "Jean de" → given "Jean", dropping-particle "de"
            $given = $m[1];
            $dp = trim($m[2]);
        }
        if ($suffix === '' && $given !== '' && preg_match('/^(.*?),\s*(!\s*)?((?:Jr|Sr|II|III|IV|V)\.?)$/u', $given, $m)) {
            $given = $m[1];
            $suffix = $m[3];
            $commaSuffix = $m[2] !== '';
        }

        return new self($family, $given, $dp, $ndp, $suffix, $this->literal, $commaSuffix, $this->staticOrdering, $this->parseNames);
    }

    public function isLiteral(): bool
    {
        return $this->literal !== '' || ($this->given === '' && $this->family === '');
    }

    /** Names in Chinese, Japanese or Korean script render family-first without spaces. */
    public function isCjk(): bool
    {
        return preg_match('/^[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]+$/u', $this->family . $this->given) === 1;
    }

    /** Names not in Latin/Cyrillic/Greek script keep their native order and never invert. */
    public function isRomanesque(): bool
    {
        return preg_match('/^[\p{Latin}\p{Cyrillic}\p{Greek}\p{Common}\p{M}\']*$/u', $this->family . $this->given) === 1;
    }
}
