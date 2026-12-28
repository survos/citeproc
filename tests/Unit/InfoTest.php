<?php

declare(strict_types=1);

namespace Survos\CiteProc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Survos\CiteProc\Style\StyleParser;

final class InfoTest extends TestCase
{
    public function testAuthorNamesAreNotMistakenForNameElements(): void
    {
        $xml = <<<'XML'
            <style xmlns="http://purl.org/net/xbiblio/csl" version="1.0">
              <info><title>T</title><author><name>Ada Lovelace</name><email>ada@example.org</email></author></info>
              <citation><layout><names variable="author"><name form="short"/></names></layout></citation>
            </style>
            XML;
        $info = StyleParser::parseInfo($xml);
        $style = StyleParser::parseStyle($xml);

        $this->assertSame('T', $info->title);
        $this->assertSame('Ada Lovelace', $info->authors[0]->name);
        $this->assertSame('ada@example.org', $info->authors[0]->email);
        $this->assertNotNull($style->citation->layout->children[0]->name());
    }
}
