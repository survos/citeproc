<?php

declare(strict_types=1);

namespace Survos\CiteProc\Locale;

use Composer\InstalledVersions;
use Survos\CiteProc\Style\StyleParser;

/** Loads locale files from the citation-style-language/locales package (or any directory). */
final class LocaleRepository
{
    private static ?self $default = null;

    /** @var array<string, ?Locale> */
    private array $cache = [];
    /** @var array<string,string>|null base language => primary dialect */
    private ?array $primaryDialects = null;

    public function __construct(private readonly string $directory)
    {
    }

    public static function default(): self
    {
        if (self::$default === null) {
            $dir = InstalledVersions::isInstalled('citation-style-language/locales')
                ? InstalledVersions::getInstallPath('citation-style-language/locales')
                : null;
            if ($dir === null || !is_dir($dir)) {
                throw new \RuntimeException('citation-style-language/locales is not installed');
            }
            self::$default = new self($dir);
        }
        return self::$default;
    }

    public function load(string $lang): ?Locale
    {
        if (!array_key_exists($lang, $this->cache)) {
            $file = $this->directory . "/locales-$lang.xml";
            $this->cache[$lang] = is_file($file) ? StyleParser::parseLocale(file_get_contents($file)) : null;
        }
        return $this->cache[$lang];
    }

    public function primaryDialect(string $base): ?string
    {
        if ($this->primaryDialects === null) {
            $json = @file_get_contents($this->directory . '/locales.json');
            $this->primaryDialects = $json ? (json_decode($json, true)['primary-dialects'] ?? []) : [];
        }
        return $this->primaryDialects[$base] ?? null;
    }

    /** "de" → "de-DE", "en_us" → "en-US". */
    public function normalize(string $lang): string
    {
        $parts = preg_split('/[-_]/', $lang);
        $base = strtolower($parts[0]);
        if (count($parts) === 1) {
            return $this->primaryDialect($base) ?? $base;
        }
        return $base . '-' . strtoupper($parts[1]);
    }
}
