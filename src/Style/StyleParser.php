<?php

declare(strict_types=1);

namespace Survos\CiteProc\Style;

use Survos\CiteProc\Locale\Locale;
use Survos\XmlMapper\Mapper;

/** Parses CSL style and locale XML into the typed model. */
final class StyleParser
{
    public const string NS = 'http://purl.org/net/xbiblio/csl';

    private static ?Mapper $mapper = null;
    private static ?Mapper $infoMapper = null;

    public static function parseStyle(string $xml): Style
    {
        self::$mapper ??= new Mapper(self::NS, [Style::class, Locale::class], xmlBooleans: true);

        return self::read(self::$mapper, $xml, Style::class);
    }

    public static function parseLocale(string $xml): Locale
    {
        self::$mapper ??= new Mapper(self::NS, [Style::class, Locale::class], xmlBooleans: true);

        return self::read(self::$mapper, $xml, Locale::class);
    }

    public static function parseInfo(string $xml): Info
    {
        self::$infoMapper ??= new Mapper(self::NS, [InfoDocument::class]);

        return self::read(self::$infoMapper, $xml, InfoDocument::class)->info
            ?? throw new \InvalidArgumentException('The style has no cs:info');
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $class
     *
     * @return T
     */
    private static function read(Mapper $mapper, string $xml, string $class): object
    {
        try {
            $root = $mapper->read($xml);
        } catch (\TypeError) {
            $root = null; // an unmapped root element
        }

        return $root instanceof $class ? $root : throw new \InvalidArgumentException("Not a CSL document of type $class");
    }
}
