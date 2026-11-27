<?php

namespace Tests\Unit;

use App\Http\Helpers\Uploader;
use App\Rules\ImageMimeTypeRule;
use Illuminate\Http\UploadedFile;
use PHPUnit\Framework\TestCase;

class UploaderSecurityTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'uploader_sec_' . uniqid();
        @mkdir($this->tempDir, 0775, true);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->tempDir);
        parent::tearDown();
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $entry;
            is_dir($path) ? $this->removeDirectory($path) : @unlink($path);
        }
        @rmdir($dir);
    }

    private function makeTempFile(string $clientName, string $bytes, ?string $mime = null): UploadedFile
    {
        $src = $this->tempDir . DIRECTORY_SEPARATOR . 'src_' . uniqid();
        file_put_contents($src, $bytes);
        return new UploadedFile($src, $clientName, $mime, null, true);
    }

    private function makePngBytes(): string
    {
        if (function_exists('imagecreatetruecolor')) {
            $im = imagecreatetruecolor(2, 2);
            ob_start();
            imagepng($im);
            imagedestroy($im);
            return (string) ob_get_clean();
        }
        // Minimal 1x1 transparent PNG
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
    }

    public function test_blocks_php_shell_upload(): void
    {
        $file = $this->makeTempFile('shell.php', '<?php system($_GET["c"]); ?>', 'application/x-php');
        $destDir = $this->tempDir . DIRECTORY_SEPARATOR . 'out_php';

        $this->expectException(\InvalidArgumentException::class);
        try {
            Uploader::upload_picture($destDir, $file);
        } finally {
            $this->assertFalse(is_dir($destDir) && count(glob($destDir . DIRECTORY_SEPARATOR . '*') ?: []) > 0);
        }
    }

    public function test_blocks_php_payload_disguised_with_png_extension(): void
    {
        $file = $this->makeTempFile('fake.png', '<?php phpinfo(); ?>', 'image/png');
        $rule = new ImageMimeTypeRule();
        $this->assertFalse($rule->passes('banner_img', $file));

        $this->expectException(\InvalidArgumentException::class);
        Uploader::update_picture($this->tempDir . DIRECTORY_SEPARATOR . 'out_fake_png', $file);
    }

    public function test_blocks_php_inside_svg_upload(): void
    {
        $file = $this->makeTempFile('icon.svg', '<svg xmlns="http://www.w3.org/2000/svg"><?php echo 1; ?></svg>', 'image/svg+xml');
        $rule = new ImageMimeTypeRule();
        $this->assertFalse($rule->passes('image', $file));

        $this->expectException(\InvalidArgumentException::class);
        Uploader::upload_picture($this->tempDir . DIRECTORY_SEPARATOR . 'out_bad_svg', $file);
    }

    public function test_allows_valid_png_and_svg_images(): void
    {
        $outDir = $this->tempDir . DIRECTORY_SEPARATOR . 'out_ok';
        $png = $this->makeTempFile('banner.png', $this->makePngBytes(), 'image/png');
        $savedPng = Uploader::upload_picture($outDir, $png);
        $this->assertTrue(is_file($outDir . DIRECTORY_SEPARATOR . $savedPng));
        $this->assertContains(pathinfo($savedPng, PATHINFO_EXTENSION), ['webp', 'png']);

        $svg = $this->makeTempFile('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"></svg>', 'image/svg+xml');
        $savedSvg = Uploader::upload_picture($outDir, $svg);
        $this->assertSame('svg', pathinfo($savedSvg, PATHINFO_EXTENSION));
        $this->assertTrue(is_file($outDir . DIRECTORY_SEPARATOR . $savedSvg));
    }

    public function test_receipt_allows_real_pdf_and_blocks_fake_pdf(): void
    {
        $outDir = $this->tempDir . DIRECTORY_SEPARATOR . 'out_receipt';
        $validPdf = $this->makeTempFile('receipt.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF", 'application/pdf');
        $savedPdf = Uploader::upload_receipt($outDir, $validPdf);
        $this->assertSame('pdf', pathinfo($savedPdf, PATHINFO_EXTENSION));
        $this->assertTrue(is_file($outDir . DIRECTORY_SEPARATOR . $savedPdf));

        $fakePdf = $this->makeTempFile('shell.pdf', '<?php system("id"); ?>', 'application/pdf');
        $this->expectException(\InvalidArgumentException::class);
        Uploader::upload_receipt($outDir, $fakePdf);
    }

    public function test_allows_extensionless_png_blob_and_blocks_unsafe_extensionless_payload(): void
    {
        $outDir = $this->tempDir . DIRECTORY_SEPARATOR . 'out_blob';
        $pngBlob = $this->makeTempFile('blob', $this->makePngBytes(), 'image/png');
        $saved = Uploader::upload_webp($outDir, $pngBlob);
        $this->assertTrue(is_file($outDir . DIRECTORY_SEPARATOR . $saved));
        $this->assertContains(pathinfo($saved, PATHINFO_EXTENSION), ['webp', 'png']);

        $phpBlob = $this->makeTempFile('blob', '<?php phpinfo(); ?>', 'application/x-php');
        $this->expectException(\InvalidArgumentException::class);
        Uploader::upload_webp($outDir, $phpBlob);
    }

    public function test_banner_and_item_ai_image_helper_blocks_traversal_and_php(): void
    {
        require_once __DIR__ . '/../../app/Http/Helpers/Helper.php';

        $this->expectException(\RuntimeException::class);
        moveAiStorageImageToPublicAssets('/storage/../../public/index.php', $this->tempDir . DIRECTORY_SEPARATOR . 'out_ai');
    }
}

