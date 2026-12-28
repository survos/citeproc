<?php

declare(strict_types=1);

namespace Survos\CiteProc\Tests\Spec;

use Survos\CiteProc\CiteProc;

/** One human-readable test from citation-style-language/test-suite (processor-tests/humans/*.txt). */
final readonly class Fixture
{
    /** sections this harness cannot run yet */
    public const array UNSUPPORTED = ['CITATIONS', 'BIBENTRIES', 'BIBSECTION', 'ABBREVIATIONS', 'OPTIONS'];

    /** @param array<string,string> $sections */
    public function __construct(public string $name, public array $sections)
    {
    }

    public static function load(string $file): self
    {
        $text = file_get_contents($file);
        preg_match_all('/>>=+\s*([A-Z-]+)\s*=+>>\n?(.*?)\n?<<=+\s*\1\s*=+<</s', $text, $m, PREG_SET_ORDER);
        $sections = [];
        foreach ($m as [, $key, $value]) {
            $sections[$key] = $value;
        }
        return new self(basename($file, '.txt'), $sections);
    }

    public static function directory(): string
    {
        return dirname(__DIR__, 2) . '/var/test-suite/processor-tests/humans';
    }

    /** @return array<string,string> name => path */
    public static function all(): array
    {
        $out = [];
        foreach (glob(self::directory() . '/*.txt') ?: [] as $f) {
            $out[basename($f, '.txt')] = $f;
        }
        ksort($out);
        return $out;
    }

    public function mode(): string
    {
        return trim($this->sections['MODE'] ?? '');
    }

    public function expected(): string
    {
        return $this->sections['RESULT'] ?? '';
    }

    /** Why this fixture cannot run, or null. */
    public function unsupported(): ?string
    {
        foreach (self::UNSUPPORTED as $s) {
            if (isset($this->sections[$s])) {
                return "uses $s";
            }
        }
        if (!in_array($this->mode(), ['citation', 'bibliography'], true)) {
            return 'mode ' . $this->mode();
        }
        return null;
    }

    public function run(): string
    {
        $items = json_decode($this->sections['INPUT'] ?? '[]', true, flags: JSON_THROW_ON_ERROR);
        $cp = new CiteProc($this->sections['CSL']);
        if ($this->mode() === 'bibliography') {
            return $cp->bibliography($items);
        }
        if (isset($this->sections['CITATION-ITEMS'])) {
            $citations = json_decode($this->sections['CITATION-ITEMS'], true, flags: JSON_THROW_ON_ERROR);
            return implode("\n", array_map(static fn (array $c) => $cp->citation($c, $items), $citations));
        }
        return $cp->citation(array_map(static fn (array $i) => ['id' => $i['id'] ?? ''], $items), $items);
    }
}
