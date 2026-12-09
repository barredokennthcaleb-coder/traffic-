<?php

use App\Libraries\ImageOptimizer;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class ImageOptimizerTest extends CIUnitTestCase
{
    private string $path;

    protected function setUp(): void
    {
        parent::setUp();

        if (! function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped('GD is not available.');
        }

        $this->path = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'image-optimizer-test-' . bin2hex(random_bytes(4)) . '.png';

        $image = imagecreatetruecolor(2000, 1000);
        $background = imagecolorallocate($image, 15, 23, 42);
        imagefilledrectangle($image, 0, 0, 2000, 1000, $background);

        for ($x = 0; $x < 2000; $x += 20) {
            $color = imagecolorallocate($image, 16 + ($x % 200), 185, 129);
            imagefilledrectangle($image, $x, 0, $x + 9, 1000, $color);
        }

        imagepng($image, $this->path, 9);
        imagedestroy($image);
    }

    protected function tearDown(): void
    {
        if (isset($this->path)) {
            @unlink($this->path);
            @unlink($this->path . '.opt');
        }

        parent::tearDown();
    }

    public function testLargePngIsResized(): void
    {
        $this->assertTrue(ImageOptimizer::optimize($this->path, 640, 80));

        $info = getimagesize($this->path);

        $this->assertNotFalse($info);
        $this->assertSame(640, $info[0]);
        $this->assertSame(320, $info[1]);
    }

    public function testMissingFileFailsSafely(): void
    {
        $this->assertFalse(ImageOptimizer::optimize($this->path . '.missing', 640, 80));
    }
}
