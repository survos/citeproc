<?php

declare(strict_types=1);

namespace Survos\CiteProc\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Survos\CiteProc\CiteProc;

/** Smoke tests against real styles from citation-style-language/styles. */
final class StylesTest extends TestCase
{
    private const array ITEMS = [
        [
            'id' => 'tolkien', 'type' => 'book', 'title' => 'The lord of the rings',
            'author' => [['family' => 'Tolkien', 'given' => 'John Ronald Reuel']],
            'issued' => ['date-parts' => [[1954, 7, 29]]],
            'publisher' => 'Allen & Unwin', 'publisher-place' => 'London',
        ],
        [
            'id' => 'turing', 'type' => 'article-journal', 'title' => 'On computable numbers',
            'container-title' => 'Proceedings of the London Mathematical Society', 'volume' => '42', 'page' => '230-265',
            'author' => [['family' => 'Turing', 'given' => 'Alan M.']],
            'issued' => ['date-parts' => [[1937]]], 'DOI' => '10.1112/plms/s2-42.1.230',
        ],
    ];

    /** @return iterable<string, array{string, string, string}> */
    public static function styles(): iterable
    {
        yield 'apa' => [
            'apa',
            "<div class=\"csl-bib-body\">\n"
            . "  <div class=\"csl-entry\">Tolkien, J. R. R. (1954). <i>The lord of the rings</i>. Allen &#38; Unwin.</div>\n"
            . "  <div class=\"csl-entry\">Turing, A. M. (1937). On computable numbers. <i>Proceedings of the London Mathematical Society</i>, <i>42</i>, 230–265. https://doi.org/10.1112/plms/s2-42.1.230</div>\n"
            . '</div>',
            '(Tolkien, 1954; Turing, 1937, p. 233)',
        ];
        yield 'chicago-author-date' => [
            'chicago-author-date',
            "<div class=\"csl-bib-body\">\n"
            . "  <div class=\"csl-entry\">Tolkien, John Ronald Reuel. 1954. <i>The Lord of the Rings</i>. Allen &#38; Unwin.</div>\n"
            . "  <div class=\"csl-entry\">Turing, Alan M. 1937. “On Computable Numbers.” <i>Proceedings of the London Mathematical Society</i> 42: 230–65. https://doi.org/10.1112/plms/s2-42.1.230.</div>\n"
            . '</div>',
            '(Tolkien 1954; Turing 1937, 233)',
        ];
        yield 'ieee' => [
            'ieee',
            "<div class=\"csl-bib-body\">\n"
            . "  <div class=\"csl-entry\"><div class=\"csl-left-margin\">[1]</div><div class=\"csl-right-inline\">J. R. R. Tolkien, <i>The lord of the rings</i>. London: Allen &#38; Unwin, 1954.</div></div>\n"
            . "  <div class=\"csl-entry\"><div class=\"csl-left-margin\">[2]</div><div class=\"csl-right-inline\">A. M. Turing, “On computable numbers,” <i>Proceedings of the London Mathematical Society</i>, vol. 42, pp. 230–265, 1937, doi: 10.1112/plms/s2-42.1.230.</div></div>\n"
            . '</div>',
            '[1], [2, p. 233]',
        ];
    }

    #[DataProvider('styles')]
    public function testStyle(string $id, string $bibliography, string $citation): void
    {
        $csl = file_get_contents(dirname(__DIR__, 2) . "/vendor/citation-style-language/styles/$id.csl");
        $cp = new CiteProc($csl);
        $this->assertSame($bibliography, $cp->bibliography(self::ITEMS));
        $this->assertSame($citation, $cp->citation([['id' => 'tolkien'], ['id' => 'turing', 'locator' => '233']], self::ITEMS));
    }
}
