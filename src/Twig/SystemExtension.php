<?php

namespace Wexample\SymfonyTemplate\Twig;

use Exception;
use Symfony\Component\HttpKernel\KernelInterface;
use Twig\TwigFunction;
use Wexample\SymfonyHelpers\Attribute\WorkerSafe;
use Wexample\SymfonyHelpers\Twig\AbstractExtension;

/**
 * The one `system_version` there is. symfony-loader, which depends on this
 * package, registers this same service rather than an extension of its own,
 * so that an app with both bundles does not get the function twice.
 */
class SystemExtension extends AbstractExtension
{
    /**
     * The content of each version file asked for, null where there is none:
     * the file ships with the code, and a deployment replaces the process
     * along with it.
     *
     * @var array<string, string|null>
     */
    #[WorkerSafe('A version file deployed with the code, read once per process.')]
    private array $versions = [];

    public function __construct(private readonly KernelInterface $kernel)
    {

    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction(
                'system_version',
                [
                    $this,
                    'systemVersion',
                ]
            ),
        ];
    }

    /**
     * @throws Exception
     */
    public function systemVersion(
        string $versionFile = 'version.txt'
    ): ?string {
        if (array_key_exists($versionFile, $this->versions)) {
            return $this->versions[$versionFile];
        }

        $versionFilePath = $this->kernel->getProjectDir() . '/' . $versionFile;

        return $this->versions[$versionFile] = is_file($versionFilePath)
            ? trim(file_get_contents($versionFilePath))
            : null;
    }
}
