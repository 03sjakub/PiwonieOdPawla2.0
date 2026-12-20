<?php

namespace Tests\Unit;

use App\Validator\ImageService;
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

    public function testSmallPhotoKeepsSizeButLosesHiddenData(): void
    {
        $this->createJpeg(800, 600);
        $jpeg = file_get_contents($this->file);
        $payload = "Exif\0\0GPS-SECRET-LOCATION";
        $segment = "\xFF\xE1" . pack('n', strlen($payload) + 2) . $payload;
        file_put_contents($this->file, substr($jpeg, 0, 2) . $segment . substr($jpeg, 2) . '<?php echo 1; ?>');

        (new ImageService())->limitSize($this->file);

        $after = file_get_contents($this->file);
        [$width, $height] = getimagesize($this->file);

        $this->assertSame(800, $width);
        $this->assertSame(600, $height);
        $this->assertSame(false, str_contains($after, 'GPS-SECRET-LOCATION'));
        $this->assertSame(false, str_contains($after, '<?php'));
    }
}