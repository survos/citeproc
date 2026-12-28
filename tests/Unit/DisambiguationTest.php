<?php

declare(strict_types=1);

namespace Survos\CiteProc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Survos\CiteProc\CiteProc;

final class DisambiguationTest extends TestCase
{
    public function testApaSameAuthorSameYearMatchesBetweenCitationAndBibliography(): void
    {
        $cp = new CiteProc(self::style('apa'));
        $items = [self::book('z', 'Zebras', 'Ada', 'Lovelace', [[2020]]), self::book('a', 'Aardvarks', 'Ada', 'Lovelace', [[2020]])];

        // suffixes follow bibliography order, not input order
        $this->assertSame('(Lovelace, 2020b)', $cp->citation([['id' => 'z']], $items));
        $this->assertSame('(Lovelace, 2020a)', $cp->citation([['id' => 'a']], $items));
        $entries = $cp->bibliographyEntries($items);
        $this->assertStringContainsString('(2020a). <i>Aardvarks</i>', $entries[0]);
        $this->assertStringContainsString('(2020b). <i>Zebras</i>', $entries[1]);
    }

    public function testApaDifferentAuthorsGetInitialsNotSuffixes(): void
    {
        $cp = new CiteProc(self::style('apa'));
        $items = [self::book('1', 'One', 'Ada', 'Smith', [[2020]]), self::book('2', 'Two', 'Bob', 'Smith', [[2020]])];

        $this->assertSame('(A. Smith, 2020)', $cp->citation([['id' => '1']], $items));
        $this->assertSame('(B. Smith, 2020)', $cp->citation([['id' => '2']], $items));
    }

    public function testNewItemsChangeEarlierDecisions(): void
    {
        $cp = new CiteProc(self::style('apa'));
        $one = [self::book('1', 'One', 'Ada', 'Smith', [[2020]])];

        $this->assertSame('(Smith, 2020)', $cp->citation([['id' => '1']], $one));
        $this->assertSame('(Smith, 2020a)', $cp->citation([['id' => '1']], [...$one, self::book('2', 'Two', 'Ada', 'Smith', [[2020]])]));
    }

    public function testImplicitSuffixFollowsTheLastYearOfARange(): void
    {
        $items = [self::book('1', 'One', 'Ada', 'Smith', [[1998], [1999]]), self::book('2', 'Two', 'Ada', 'Smith', [[1998], [1999]])];

        $this->assertSame('Smith 1998–1999b', new CiteProc(self::minimal())->citation([['id' => '2']], $items));
    }

    public function testMoreThanTwentySixWorks(): void
    {
        $items = array_map(static fn (int $i) => self::book("i$i", "Book $i", 'Ada', 'Smith', [[2000]]), range(1, 28));
        $cp = new CiteProc(self::minimal());

        $this->assertSame('Smith 2000z', $cp->citation([['id' => 'i26']], $items));
        $this->assertSame('Smith 2000aa', $cp->citation([['id' => 'i27']], $items));
        $this->assertSame('Smith 2000ab', $cp->citation([['id' => 'i28']], $items));
    }

    private static function style(string $name): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2)."/vendor/citation-style-language/styles/$name.csl");
    }

    private static function minimal(): string
    {
        return <<<'XML'
            <style xmlns="http://purl.org/net/xbiblio/csl" version="1.0">
              <citation disambiguate-add-year-suffix="true"><layout delimiter="; "><group delimiter=" ">
                <names variable="author"><name form="short"/></names>
                <date variable="issued"><date-part name="year"/></date>
              </group></layout></citation>
            </style>
            XML;
    }

    /** @return array<string, mixed> */
    private static function book(string $id, string $title, string $given, string $family, array $dateParts): array
    {
        return ['id' => $id, 'type' => 'book', 'title' => $title, 'author' => [['family' => $family, 'given' => $given]], 'issued' => ['date-parts' => $dateParts]];
    }
}
