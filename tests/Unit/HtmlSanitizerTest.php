<?php

namespace Tests\Unit;

use App\Helpers\HtmlSanitizer;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    public function testKeepsQuillFormatting(): void
    {
        $html = '<p class="ql-align-center">Piwonia <strong>biała</strong>, <em>pachnąca</em></p><ol><li class="ql-indent-1">Jeden</li></ol>';

        $this->assertSame($html, HtmlSanitizer::clean($html));
    }

    public function testRemovesScriptsAndEventHandlers(): void
    {
        $clean = HtmlSanitizer::clean('<p onclick="alert(1)">Tekst</p><script>alert(2)</script><img src=x onerror="alert(3)">');

        $this->assertSame('<p>Tekst</p>', $clean);
    }

    public function testRemovesDispatcherAttributesAndForeignClasses(): void
    {
        $clean = HtmlSanitizer::clean('<span data-on-click="goBack" class="ql-size-large evil" style="color:red">X</span>');

        $this->assertSame('<span class="ql-size-large">X</span>', $clean);
    }

    public function testDropsUnsafeLinkTargets(): void
    {
        $this->assertSame('<a>klik</a>', HtmlSanitizer::clean('<a href="javascript:alert(1)">klik</a>'));
        $this->assertSame('<a>klik</a>', HtmlSanitizer::clean('<a href="java&#09;script:alert(1)">klik</a>'));
        $this->assertSame('<a>klik</a>', HtmlSanitizer::clean('<a href="//evil.example">klik</a>'));
    }

    public function testKeepsSafeLinks(): void
    {
        $clean = HtmlSanitizer::clean('<a href="https://example.com/a?b=1">strona</a>');

        $this->assertSame('<a href="https://example.com/a?b=1" target="_blank" rel="noopener noreferrer nofollow">strona</a>', $clean);
    }

    public function testUnwrapsUnknownTagsButKeepsText(): void
    {
        $this->assertSame('<p>Ala ma kota</p>', HtmlSanitizer::clean('<div><p>Ala <font>ma</font> kota</p></div>'));
    }

    public function testEmptyInput(): void
    {
        $this->assertSame('', HtmlSanitizer::clean(null));
        $this->assertSame('', HtmlSanitizer::clean('   '));
    }
}