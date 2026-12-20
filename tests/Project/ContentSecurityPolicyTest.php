<?php

namespace Tests\Project;

use PHPUnit\Framework\TestCase;

class ContentSecurityPolicyTest extends TestCase
{
    private static function files(): array
    {
        $root = dirname(__DIR__, 2);
        $files = [];

        foreach (['Views', 'app', 'Public/js'] as $dir) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/' . $dir));

            foreach ($iterator as $file) {
                if ($file->isFile() && in_array($file->getExtension(), ['php', 'js'], true)) {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }

    public function testNoInlineEventHandlers(): void
    {
        $found = [];

        foreach (self::files() as $file) {
            foreach (file($file) as $number => $line) {
                if (preg_match('/<[^>]*\son[a-z]+\s*=/i', $line) || preg_match('/^\s*on[a-z]+\s*=\s*["\']/i', $line)) {
                    $found[] = basename($file) . ':' . ($number + 1);
                }
            }
        }

        $this->assertSame([], $found, 'Inline event handlers are blocked by CSP: ' . implode(', ', $found));
    }

    public function testNoJavascriptUrls(): void
    {
        $found = [];

        foreach (self::files() as $file) {
            if (stripos(file_get_contents($file), 'href="javascript:') !== false) {
                $found[] = basename($file);
            }
        }

        $this->assertSame([], $found);
    }

    public function testEveryInlineScriptTagHasNonce(): void
    {
        $found = [];

        foreach (self::files() as $file) {
            if (!str_ends_with($file, '.php')) {
                continue;
            }

            foreach (file($file) as $number => $line) {
                $line = preg_replace('/<\?(=|php).*?\?>/', '', $line);

                if (preg_match('/<script(?![^>]*(nonce=|ld\+json))[\s>]/i', $line)) {
                    $found[] = basename($file) . ':' . ($number + 1);
                }
            }
        }

        $this->assertSame([], $found, 'Script tags without nonce: ' . implode(', ', $found));
    }

    public function testPolicyRestrictsFormTargetsAndDefaults(): void
    {
        $config = file_get_contents(dirname(__DIR__, 2) . '/configure.php');

        $this->assertStringContainsString("\"default-src 'self'\"", $config);
        $this->assertStringContainsString("\"form-action 'self' https://furgonetka.pl https://*.furgonetka.pl\"", $config);
        $this->assertStringContainsString("\"object-src 'none'\"", $config);
    }

    public function testFormActionsDoNotPrintRawRequestUri(): void
    {
        $found = [];

        foreach (glob(dirname(__DIR__, 2) . '/Views/{,*/,*/*/}*.php', GLOB_BRACE) as $file) {
            if (preg_match('/action=\"<\?=\s*\$_SERVER\[.REQUEST_URI.\]/', file_get_contents($file))) {
                $found[] = basename($file);
            }
        }

        $this->assertSame([], $found);
    }
}