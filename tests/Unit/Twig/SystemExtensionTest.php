<?php

declare(strict_types=1);

namespace Wexample\SymfonyTemplate\Tests\Unit\Twig;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\KernelInterface;
use Wexample\SymfonyTemplate\Twig\SystemExtension;

/**
 * The version a page prints, read from a file deployed with the code: once
 * per process, not once per page.
 */
class SystemExtensionTest extends TestCase
{
    private string $projectDir;

    private SystemExtension $extension;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/system-extension-test-'.uniqid();
        mkdir($this->projectDir, 0777, true);

        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getProjectDir')->willReturn($this->projectDir);

        $this->extension = new SystemExtension($kernel);
    }

    protected function tearDown(): void
    {
        @unlink($this->projectDir.'/version.txt');
        @unlink($this->projectDir.'/other.txt');
        @rmdir($this->projectDir);
    }

    public function testTheVersionIsReadTrimmedAndKept(): void
    {
        file_put_contents($this->projectDir.'/version.txt', " 1.2.3\n");

        $this->assertSame('1.2.3', $this->extension->systemVersion());

        // Kept: the file is not read again.
        file_put_contents($this->projectDir.'/version.txt', '9.9.9');
        $this->assertSame('1.2.3', $this->extension->systemVersion());
    }

    public function testAMissingFileIsNullAndEachFileIsKeptApart(): void
    {
        file_put_contents($this->projectDir.'/other.txt', '2.0.0');

        $this->assertNull($this->extension->systemVersion());
        $this->assertSame('2.0.0', $this->extension->systemVersion('other.txt'));
    }

    public function testTheFunctionIsRegisteredOnce(): void
    {
        $names = array_map(
            static fn ($function) => $function->getName(),
            $this->extension->getFunctions()
        );

        $this->assertSame(['system_version'], $names);
    }
}
