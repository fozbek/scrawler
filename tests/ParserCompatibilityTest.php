<?php

namespace Scrawler\Tests;

use PHPUnit\Framework\TestCase;
use Scrawler\Scrawler;

final class ParserCompatibilityTest extends TestCase
{
    public function testPreservesUtf8WhitespaceAndAttributeValues(): void
    {
        $html = "<div><a href=\"\" title=\"ไทย &amp; İ\">  café   \n  👋 &amp; tea </a></div>";
        $result = (new Scrawler())->scrape($html, [
            'text' => 'a',
            'empty' => 'a@href',
            'missing' => 'a@id',
            'title' => 'a@title',
            'document' => null,
        ], true);

        self::assertSame([
            'text' => "café   \n  👋 & tea",
            'empty' => '',
            'missing' => null,
            'title' => 'ไทย & İ',
            'document' => null,
        ], $result);
    }

    public function testStandaloneTableRowAndImplicitClosingTags(): void
    {
        $result = (new Scrawler())->scrape('<tr><td>One<td>Two</tr>', [
            'cells' => ['tr > td' => ['text' => null]],
        ], true);
        self::assertSame(['cells' => [['text' => 'One'], ['text' => 'Two']]], $result);
    }

    public function testNestedListsCanMatchTheCurrentElementWithoutLeakingSiblings(): void
    {
        $html = '<div id="a"><b>A</b><b>B</b></div><div id="b"><b>C</b></div>';
        $result = (new Scrawler())->scrape($html, [
            'rows' => [
                'div' => [
                    'id' => '@id',
                    'self' => 'div@id',
                    'children' => ['list-selector' => 'b', 'content' => ['label' => [null, 'lower']]],
                ],
            ],
        ], true);

        self::assertSame([
            'rows' => [
                ['id' => 'a', 'self' => 'a', 'children' => [['label' => 'a'], ['label' => 'b']]],
                ['id' => 'b', 'self' => 'b', 'children' => [['label' => 'c']]],
            ],
        ], $result);
    }

    public function testFirstAndLastAreScopedToEachParent(): void
    {
        $html = "<ul><li>A</li><li>B</li></ul><ul><li>C</li><li>D</li></ul>";
        $result = (new Scrawler())->scrape($html, [
            'first' => ['list-selector' => 'li:first-child', 'content' => ['text' => null]],
            'last' => ['list-selector' => 'li:last-child', 'content' => ['text' => null]],
        ], true);
        self::assertSame([
            'first' => [['text' => 'A'], ['text' => 'C']],
            'last' => [['text' => 'B'], ['text' => 'D']],
        ], $result);
    }

    public function testLegacyPseudoClassesAndQuotedAttributes(): void
    {
        $html = '<p data-id=":empty">One <b>bold</b></p><p>Two</p>';
        $result = (new Scrawler())->scrape($html, [
            'empty' => 'p:empty',
            'full' => 'p:not-empty',
            'has' => 'p:has(b)',
            'contains' => 'p:contains("TWO", false, true)',
            'quoted' => 'p[data-id=":empty"]',
            'missing' => 'p:contains("bold")',
        ], true);
        self::assertSame([
            'empty' => 'Two',
            'full' => 'One bold',
            'has' => 'One bold',
            'contains' => 'Two',
            'quoted' => 'One bold',
            'missing' => null,
        ], $result);
    }
}
