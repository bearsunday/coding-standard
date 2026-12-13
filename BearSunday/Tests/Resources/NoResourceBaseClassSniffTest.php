<?php

declare(strict_types=1);

namespace BearSunday\Tests\Resources;

use BearSunday\Tests\SniffTestCase;

use function array_keys;
use function copy;
use function file_exists;
use function getmypid;
use function is_dir;
use function mkdir;
use function rmdir;
use function sys_get_temp_dir;
use function uniqid;
use function unlink;

final class NoResourceBaseClassSniffTest extends SniffTestCase
{
    private string $resourceFile = '';
    private string $supportFile  = '';
    private string $tempDir      = '';

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/BearSundayTests-' . getmypid() . '-' . uniqid('', true);

        $resourceDir = $this->tempDir . '/Resource/Page';
        self::assertTrue(is_dir($resourceDir) || mkdir($resourceDir, 0o755, true));

        $supportDir = $this->tempDir . '/Support';
        self::assertTrue(is_dir($supportDir) || mkdir($supportDir, 0o755, true));

        $fixture = __DIR__ . '/Fixtures/NoResourceBaseClassUnitTest.inc';

        $this->resourceFile = $resourceDir . '/ArticleTest.php';
        self::assertTrue(copy($fixture, $this->resourceFile));

        $this->supportFile = $supportDir . '/ArticleTest.php';
        self::assertTrue(copy($fixture, $this->supportFile));
    }

    protected function tearDown(): void
    {
        foreach ([$this->resourceFile, $this->supportFile] as $file) {
            if (! file_exists($file)) {
                continue;
            }

            unlink($file);
        }

        foreach (['/Resource/Page', '/Resource', '/Support', ''] as $dir) {
            if (! is_dir($this->tempDir . $dir)) {
                continue;
            }

            rmdir($this->tempDir . $dir);
        }
    }

    public function testSniffDetectsBaseClassesAndTraits(): void
    {
        $result = $this->processSniff(
            $this->sniffPath('Resources', 'NoResourceBaseClassSniff'),
            $this->resourceFile,
        );
        $errors = $result['errors'];

        $this->assertSame([32, 37, 42, 47, 54, 76, 79], array_keys($errors));
        $this->assertStringEndsWith('BaseClassFound', (string) $this->firstErrorOnLine($errors, 32)['source']);
        $this->assertStringEndsWith('TraitFound', (string) $this->firstErrorOnLine($errors, 54)['source']);
        $message = (string) $this->firstErrorOnLine($errors, 79)['message'];
        $this->assertStringContainsString('Fixtures\\Resource\\SomeTrait', $message);
    }

    public function testSniffIgnoresFilesOutsideResourcePath(): void
    {
        $result = $this->processSniff(
            $this->sniffPath('Resources', 'NoResourceBaseClassSniff'),
            $this->supportFile,
        );

        $this->assertSame([], $result['errors']);
    }
}
