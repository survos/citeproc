<?php

declare(strict_types=1);

namespace Survos\CiteProc\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Survos\CiteProc\Style\Node\Label;
use Survos\CiteProc\Style\Node\Name;
use Survos\CiteProc\Style\Node\Names;
use Survos\CiteProc\Style\Node\Substitute;
use Survos\CiteProc\Style\Node\Text;
use Survos\CiteProc\Style\StyleParser;

/** CSL renders children in source order, so interleaved elements must survive xml-mapper. */
final class DocumentOrderTest extends TestCase
{
    public function testInterleavedChildrenKeepTheirOrder(): void
    {
        $style = StyleParser::parseStyle(<<<'XML'
            <style xmlns="http://purl.org/net/xbiblio/csl" version="1.0">
              <citation><layout>
                <names variable="editor">
                  <label form="short"/><name and="symbol"/><label form="verb"/>
                  <substitute><text macro="a"/><names variable="b"/><text macro="c"/></substitute>
                </names>
              </layout></citation>
            </style>
            XML);
        $types = static fn (array $nodes) => array_map(get_class(...), $nodes);

        $names = $style->citation->layout->children[0];
        $this->assertInstanceOf(Names::class, $names);
        $this->assertSame([Label::class, Name::class, Label::class, Substitute::class], $types($names->children));
        $this->assertSame(['short', 'verb'], [$names->children[0]->form->value, $names->children[2]->form->value]);
        $this->assertSame([Text::class, Names::class, Text::class], $types($names->substitute()->children));
        $this->assertSame(['a', 'c'], [$names->substitute()->children[0]->macro, $names->substitute()->children[2]->macro]);
    }
}
