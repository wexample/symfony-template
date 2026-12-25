<?php

declare(strict_types=1);

namespace Wexample\SymfonyTemplate\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpKernel\KernelInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Wexample\SymfonyTemplate\Service\Icon\FaIconManager;
use Wexample\SymfonyTemplate\Service\Icon\MaterialIconManager;
use Wexample\SymfonyTemplate\Service\Icon\PhosphorIconManager;
use Wexample\SymfonyTemplate\Service\IconService;

/**
 * The icon libraries read from a project made on the fly: one Font Awesome
 * icon and one Material icon, each the file its library would ship.
 */
class IconServiceTest extends TestCase
{
    private string $projectDir;

    private FaIconManager $fa;

    private IconService $service;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir().'/icon-service-test-'.uniqid();

        $faDir = $this->projectDir.'/vendor/fortawesome/font-awesome/svgs/solid';
        mkdir($faDir, 0777, true);
        file_put_contents($faDir.'/coffee.svg', '<svg xmlns="http://www.w3.org/2000/svg" class="fa-shipped"></svg>');

        $materialDir = $this->projectDir.'/node_modules/material-design-icons/action/svg/production';
        mkdir($materialDir, 0777, true);
        file_put_contents($materialDir.'/ic_home_24px.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $kernel = $this->createStub(KernelInterface::class);
        $kernel->method('getProjectDir')->willReturn($this->projectDir);

        $this->fa = new FaIconManager($kernel, new ArrayAdapter());
        $this->service = new IconService(
            $this->fa,
            new MaterialIconManager($kernel, new ArrayAdapter()),
            new PhosphorIconManager($kernel, new ArrayAdapter()),
        );
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->projectDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->projectDir);
    }

    public function testUnprefixedNameIsFoundInMaterial(): void
    {
        $this->assertSame(
            '<i class="icon material-icons">home</i>',
            $this->service->icon('home')
        );
    }

    public function testUnprefixedNameFallsBackToFontAwesome(): void
    {
        $this->assertSame(
            '<i class="icon"><i class="fa fa-solid fa-coffee"></i></i>',
            $this->service->icon('solid/coffee')
        );
    }

    public function testPrefixedNameStaysInItsLibrary(): void
    {
        // "home" is a Material icon, not a Font Awesome one: asked of Font
        // Awesome, it is not found and the name is written as is.
        $this->assertSame('<i class="icon">fa:home</i>', $this->service->icon('fa:home'));
        $this->assertSame(
            '<i class="icon material-icons">home</i>',
            $this->service->icon('material:home')
        );
    }

    public function testUnknownUnprefixedNameIsWrittenAsIs(): void
    {
        $this->assertSame('<i class="icon">nowhere</i>', $this->service->icon('nowhere'));
    }

    /**
     * A name may be data — the icon chosen for a category, the one a search
     * result carries — and what comes back is printed as markup.
     */
    public function testANameThatIsMarkupIsWrittenAsText(): void
    {
        $this->assertSame(
            '<i class="icon">&lt;img src=x onerror=alert(1)&gt;</i>',
            $this->service->icon('<img src=x onerror=alert(1)>')
        );
    }

    public function testANameDoesNotCloseTheClassItIsWrittenIn(): void
    {
        $this->assertSame(
            '<i class="icon ph-bold ph-x&quot; onmouseover=&quot;alert(1)"></i>',
            $this->service->icon('ph:bold/x" onmouseover="alert(1)')
        );
    }

    public function testTheClassAndTheTagAddNothingOfTheirOwn(): void
    {
        $this->assertSame(
            '<i class="big&quot; onclick=&quot;alert(1) icon material-icons">home</i>',
            $this->service->icon('home', 'big" onclick="alert(1)')
        );

        // No tag is named that way: the icon keeps the one it has by default.
        $this->assertSame(
            '<i class="icon material-icons">home</i>',
            $this->service->icon('home', '', 'i onmouseover=alert(1)')
        );
        $this->assertSame(
            '<span class="icon material-icons">home</span>',
            $this->service->icon('home', '', 'span')
        );
    }

    public function testSvgClassesAreSeparatedFromTheShippedOnes(): void
    {
        $source = $this->service->iconSource(
            new Environment(new ArrayLoader()),
            'fa:solid/coffee',
            ['big']
        );

        $this->assertStringContainsString('class="fa-shipped icon big"', $source);
    }

    public function testSvgWithoutClassGetsOursOnly(): void
    {
        $source = $this->service->iconSource(
            new Environment(new ArrayLoader()),
            'material:home'
        );

        $this->assertStringContainsString('class="icon"', $source);
    }

    public function testIconListIsTheListBuiltOnceWithoutRenderedSources(): void
    {
        $listed = $this->service->iconList('fa');
        $this->assertSame(['solid/coffee'], array_keys($listed));

        // A source rendered meanwhile is kept by the manager, not handed out.
        $this->service->iconSource(new Environment(new ArrayLoader()), 'fa:solid/coffee');

        // A file added after the manager was made is not scanned for again.
        file_put_contents(
            $this->projectDir.'/vendor/fortawesome/font-awesome/svgs/solid/tea.svg',
            '<svg xmlns="http://www.w3.org/2000/svg"></svg>'
        );

        $this->assertSame($listed, $this->service->iconList('fa'));
        $this->assertNull($this->service->iconList('fa')['solid/coffee']['content']);
    }
}
