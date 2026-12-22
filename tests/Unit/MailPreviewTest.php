<?php

namespace Tests\Unit;

use App\Core\LanguageManager;
use App\Managers\CountryManager;
use App\Managers\MailDataManager;
use App\Managers\MailManager;
use App\Managers\MailPreviewManager;
use PHPUnit\Framework\TestCase;

class MailPreviewTest extends TestCase
{
    private function manager(): MailPreviewManager
    {
        return new MailPreviewManager(new MailManager(), new MailDataManager(new CountryManager()), new LanguageManager());
    }

    public function testEveryMailTemplateHasPreview(): void
    {
        $files = array_map(fn(string $path) => basename($path, '.php'), glob(dirname(__DIR__, 2) . '/app/Mails/*.php'));
        $templates = array_values(array_unique(array_column(MailPreviewManager::TEMPLATES, 'template')));

        sort($files);
        sort($templates);

        $this->assertSame($files, $templates);
    }

    public function testEveryPreviewRendersWithoutWarnings(): void
    {
        set_error_handler(function (int $level, string $message, string $file, int $line): bool {
            throw new \ErrorException($message, 0, $level, $file, $line);
        });

        try {
            foreach (array_keys(MailPreviewManager::TEMPLATES) as $key) {
                foreach (['pl', 'en'] as $lang) {
                    $preview = $this->manager()->preview($key, $lang);

                    $this->assertNotSame('', trim((string) $preview['subject']), "$key $lang");
                    $this->assertStringContainsString('Public/img/piw-paw.png', $preview['html'], "$key $lang");
                    $this->assertSame(false, str_contains($preview['html'], 'cid:'), "$key $lang");
                }
            }
        } finally {
            restore_error_handler();
        }
    }

    public function testOrderPreviewUsesSelectedLanguage(): void
    {
        $this->assertStringContainsString('242.00 PLN', $this->manager()->preview('autoOrder', 'pl')['html']);
        $this->assertStringContainsString('70.00 EUR', $this->manager()->preview('autoOrder', 'en')['html']);
        $this->assertSame('pl', $this->manager()->preview('shippingLabels', 'en')['lang']);
    }

    public function testUnknownTemplateIsRejected(): void
    {
        $this->assertSame(null, $this->manager()->preview('../../configure', 'pl'));
    }
}