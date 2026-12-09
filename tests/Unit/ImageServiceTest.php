<?php

namespace Tests\Unit;

use App\Services\ImageService;
use PHPUnit\Framework\TestCase;

class ImageServiceTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD extension is not enabled');
        }

        $this->file = sys_get_temp_dir() . '/image_test_' . bin2hex(random_bytes(4)) . '.jpg';
    }

    protected function tearDown(): void
    {
        if (isset($this->file) && is_file($this->file)) {
            unlink($this->file);
        }
    }

    private function createJpeg(int $width, int $height): void
    {
        $image = imagecreatetruecolor($width, $height);
        imagejpeg($image, $this->file, 90);
    }

    public function testLargePhotoIsScaledDownKeepingAspectRatio(): void
    {
        $this->createJpeg(4000, 3000);

        (new ImageService())->limitSize($this->file);

        [$width, $height] = getimagesize($this->file);
        $this->assertSame(ImageService::MAX_PHOTO_SIZE, $width);
        $this->assertSame(1200, $height);
    }

    public function testSmallPhotoIsLeftUntouched(): void
    {
        $this->createJpeg(800, 600);
        $before = md5_file($this->file);

        (new ImageService())->limitSize($this->file);

        $this->assertSame($before, md5_file($this->file));
    }
}