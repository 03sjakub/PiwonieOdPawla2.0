<?php

namespace Tests\Unit;

use App\Core\Page;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class PageDescriptionTest extends TestCase
{
    private function page(): Page
    {
        return (new ReflectionClass(Page::class))->newInstanceWithoutConstructor();
    }

    private function description(Page $page): ?string
    {
        $property = new \ReflectionProperty(Page::class, 'description');

        return $property->getValue($page);
    }

    public function testHtmlIsStrippedAndEntitiesDecoded(): void
    {
        $page = $this->page();
        $page->setDescription('<p>Piękna &amp; <strong>żółta</strong> piwonia</p>');

        $this->assertSame('Piękna & żółta piwonia', $this->description($page));
    }

    public function testWhitespaceIsCollapsed(): void
    {
        $page = $this->page();
        $page->setDescription("  Bartzella \n\n   piwonia\t pośrednia  ");

        $this->assertSame('Bartzella piwonia pośrednia', $this->description($page));
    }

    public function testShortTextIsNotTruncated(): void
    {
        $text = str_repeat('a', 160);

        $page = $this->page();
        $page->setDescription($text);

        $this->assertSame($text, $this->description($page));
    }

    public function testLongTextIsTruncatedTo160Characters(): void
    {
        $page = $this->page();
        $page->setDescription(str_repeat('Bardzo długi opis odmiany. ', 20));

        $description = $this->description($page);

        $this->assertLessThanOrEqual(160, mb_strlen($description));
        $this->assertStringEndsWith('...', $description);
    }

    public function testTruncationDoesNotBreakMultibyteCharacters(): void
    {
        $page = $this->page();
        $page->setDescription(str_repeat('ż', 300));

        $description = $this->description($page);

        $this->assertTrue(mb_check_encoding($description, 'UTF-8'));
        $this->assertSame(160, mb_strlen($description));
    }
}
