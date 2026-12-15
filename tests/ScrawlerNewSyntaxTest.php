<?php

namespace Scrawler\Tests;

use PHPUnit\Framework\TestCase;
use Scrawler\Scrawler;

final class ScrawlerNewSyntaxTest extends TestCase
{
    private Scrawler $scrawler;

    protected function setUp(): void
    {
        $this->scrawler = new Scrawler();
    }

    public function testArraySyntaxWithTransformers(): void
    {
        $html = "<div><span>  123.45  </span></div>";
        $schema = [
            "price" => ["span", "trim|float"],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertSame(123.45, $result["price"]);
    }

    public function testArraySyntaxMultipleTransformers(): void
    {
        $html = "<div><p>  hello world  </p></div>";
        $schema = [
            "text" => ["p", "trim|upper"],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertEquals("HELLO WORLD", $result["text"]);
    }

    public function testArraySyntaxWithAttribute(): void
    {
        $html = '<a href="/path/to/page">Link</a>';
        $schema = [
            "file" => ["a@href", "basename"],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertEquals("page", $result["file"]);
    }

    public function testNewListSyntax(): void
    {
        $html = '
            <div class="item">Item 1</div>
            <div class="item">Item 2</div>
            <div class="item">Item 3</div>
        ';

        $schema = [
            "items" => [
                ".item" => [
                    "text" => null,
                ],
            ],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertSame([
            ["text" => "Item 1"],
            ["text" => "Item 2"],
            ["text" => "Item 3"],
        ], $result["items"]);
    }

    public function testNewListSyntaxWithLimit(): void
    {
        $html = '
            <li>1</li><li>2</li><li>3</li><li>4</li><li>5</li>
        ';

        $schema = [
            "items" => [
                "li" => ["text" => null],
                "limit" => 3,
            ],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertSame([
            ["text" => "1"],
            ["text" => "2"],
            ["text" => "3"],
        ], $result["items"]);
    }

    public function testNewListSyntaxWithOffset(): void
    {
        $html = '
            <li>1</li><li>2</li><li>3</li><li>4</li><li>5</li>
        ';

        $schema = [
            "items" => [
                "li" => ["text" => null],
                "offset" => 2,
            ],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertSame([
            ["text" => "3"],
            ["text" => "4"],
            ["text" => "5"],
        ], $result["items"]);
    }

    public function testNewListSyntaxWithLimitAndOffset(): void
    {
        $html = '
            <li>1</li><li>2</li><li>3</li><li>4</li><li>5</li>
        ';

        $schema = [
            "items" => [
                "li" => ["text" => null],
                "offset" => 1,
                "limit" => 2,
            ],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertSame([
            ["text" => "2"],
            ["text" => "3"],
        ], $result["items"]);
    }

    public function testNewListSyntaxWithTransformers(): void
    {
        $html = '
            <div class="product">
                <span class="price">  $10.99  </span>
            </div>
            <div class="product">
                <span class="price">  $20.50  </span>
            </div>
        ';

        $schema = [
            "products" => [
                ".product" => [
                    "price" => [".price", "trim|strip_tags"],
                ],
            ],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertSame([
            ["price" => '$10.99'],
            ["price" => '$20.50'],
        ], $result["products"]);
    }

    public function testBackwardCompatibilityOldListSyntax(): void
    {
        $html = "<li>A</li><li>B</li>";

        $schema = [
            "items" => [
                "list-selector" => "li",
                "content" => [
                    "text" => null,
                ],
            ],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertSame([
            ["text" => "A"],
            ["text" => "B"],
        ], $result["items"]);
    }

    public function testComplexSchemaNewSyntax(): void
    {
        $html = '
            <article>
                <h1>  Article Title  </h1>
                <div class="meta">
                    <span class="author">John Doe</span>
                    <span class="date">2024-01-15</span>
                </div>
                <div class="tag">php</div>
                <div class="tag">web</div>
            </article>
        ';

        $schema = [
            "title" => ["h1", "trim|upper"],
            "author" => ".meta .author",
            "timestamp" => [".meta .date", "timestamp"],
            "tags" => [
                ".tag" => [
                    "name" => [null, "trim|lower"],
                ],
                "limit" => 10,
            ],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertEquals("ARTICLE TITLE", $result["title"]);
        $this->assertEquals("John Doe", $result["author"]);
        $this->assertIsInt($result["timestamp"]);
        $this->assertSame([
            ["name" => "php"],
            ["name" => "web"],
        ], $result["tags"]);
    }

    public function testAttributeFromCurrentElement(): void
    {
        $html = '
            <div class="item" id="item1" data-value="100">First</div>
            <div class="item" id="item2" data-value="200">Second</div>
        ';

        $schema = [
            "items" => [
                ".item" => [
                    "id" => "@id",
                    "value" => "@data-value",
                    "text" => null,
                ],
            ],
        ];

        $result = $this->scrawler->scrape($html, $schema, true);

        $this->assertSame([
            ["id" => "item1", "value" => "100", "text" => "First"],
            ["id" => "item2", "value" => "200", "text" => "Second"],
        ], $result["items"]);
    }
}
