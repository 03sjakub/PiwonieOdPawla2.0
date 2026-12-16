<?php

namespace Tests\Unit;

use App\Services\FileService;
use PHPUnit\Framework\TestCase;

class FileServiceSlugTest extends TestCase
{
    private function service(): FileService
    {
        return (new \ReflectionClass(FileService::class))->newInstanceWithoutConstructor();
    }

    public function testSlugIsNeverEmpty(): void
    {
        foreach (['', '!!!', '   ', '—'] as $name) {
            $this->assertSame('produkt', $this->service()->slugify($name), "name: $name");
        }

        foreach (['Пион', '牡丹'] as $name) {
            $slug = $this->service()->slugify($name);
            $this->assertTrue(FileService::isSafeSlug($slug), "name: $name, slug: $slug");
        }
    }

    public function testPolishLettersAreConverted(): void
    {
        $this->assertSame('zolta_lodz_swieta', $this->service()->slugify('Żółta łódź święta'));
    }

    public function testRegularNamesKeepTheirSlug(): void
    {
        $this->assertSame('sarah_bernhardt', $this->service()->slugify('Sarah Bernhardt'));
        $this->assertSame('coral_charm', $this->service()->slugify('Coral Charm!'));
    }

    public function testUnsafeFolderNamesAreRefused(): void
    {
        foreach (['', '.', '..', 'a/b', 'A', 'x y'] as $slug) {
            $this->assertFalse(FileService::isSafeSlug($slug), "slug: '$slug'");
        }

        $this->assertTrue(FileService::isSafeSlug('sarah_bernhardt_2'));
    }

    public function testDeletingFolderWithEmptySlugThrows(): void
    {
        $previous = getcwd();
        $sandbox = sys_get_temp_dir() . '/piwpaw-slug-test-' . bin2hex(random_bytes(4));
        mkdir($sandbox . '/Public/img/photos/keep', 0777, true);
        touch($sandbox . '/Public/img/photos/keep/photo.jpg');
        chdir($sandbox);

        $thrown = false;

        try {
            $this->service()->deleteProductFolder('');
        } catch (\InvalidArgumentException) {
            $thrown = true;
        } finally {
            chdir($previous);
        }

        $this->assertFileExists($sandbox . '/Public/img/photos/keep/photo.jpg');

        $this->assertTrue($thrown);
    }

    public function testFolderIsRemovedOnlyWhenEmpty(): void
    {
        $previous = getcwd();
        $sandbox = sys_get_temp_dir() . '/piwpaw-folder-test-' . bin2hex(random_bytes(4));
        mkdir($sandbox . '/Public/img/photos/shared', 0777, true);
        mkdir($sandbox . '/Public/img/thumbnails/shared', 0777, true);
        mkdir($sandbox . '/Public/img/photos/empty', 0777, true);
        touch($sandbox . '/Public/img/photos/shared/other_product.jpg');
        chdir($sandbox);

        try {
            $this->service()->deleteProductFolder('shared');
            $this->service()->deleteProductFolder('empty');
        } finally {
            chdir($previous);
        }

        $this->assertFileExists($sandbox . '/Public/img/photos/shared/other_product.jpg');
        $this->assertFalse(is_dir($sandbox . '/Public/img/thumbnails/shared'));
        $this->assertFalse(is_dir($sandbox . '/Public/img/photos/empty'));
    }

    public function testSlugWithTrailingNewlineIsNotSafe(): void
    {
        $this->assertSame(false, \App\Services\FileService::isSafeSlug("abc\n"));
        $this->assertSame(true, \App\Services\FileService::isSafeSlug('abc_2'));
    }
}