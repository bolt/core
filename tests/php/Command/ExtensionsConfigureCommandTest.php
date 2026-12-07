<?php

declare(strict_types=1);

namespace Bolt\Tests\Command;

use Bolt\Command\ExtensionsConfigureCommand;
use Bolt\Extension\ExtensionRegistry;
use Bolt\Tests\Command\Fixtures\FirstExtension;
use Bolt\Tests\Command\Fixtures\SecondExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;

require_once __DIR__ . '/Fixtures/first/src/FirstExtension.php';
require_once __DIR__ . '/Fixtures/second/src/SecondExtension.php';

class ExtensionsConfigureCommandTest extends TestCase
{
    private string $projectDir;

    protected function setUp(): void
    {
        $this->projectDir = sys_get_temp_dir() . '/bolt-extensions-configure-' . uniqid();

        foreach (['first', 'second'] as $name) {
            foreach (['packages', 'routes'] as $folder) {
                (new Filesystem())->dumpFile($this->file($folder, $name), "# extension_{$name}\n");
            }
        }
    }

    protected function tearDown(): void
    {
        (new Filesystem())->remove($this->projectDir);
    }

    public function testRemoveServicesOfOneExtensionKeepsTheOtherExtensions(): void
    {
        $this->execute(['--remove-services' => FirstExtension::class]);

        $this->assertFileDoesNotExist($this->file('packages', 'first'));
        $this->assertFileDoesNotExist($this->file('routes', 'first'));
        $this->assertFileExists($this->file('packages', 'second'));
        $this->assertFileExists($this->file('routes', 'second'));
    }

    public function testRemoveServicesWithoutAnExtensionRemovesThemAll(): void
    {
        $this->execute(['--remove-services' => null]);

        foreach (['first', 'second'] as $name) {
            $this->assertFileDoesNotExist($this->file('packages', $name));
            $this->assertFileDoesNotExist($this->file('routes', $name));
        }
    }

    /**
     * @param array<string, mixed> $input
     */
    private function execute(array $input): void
    {
        $registry = new class() extends ExtensionRegistry {
            public function __construct()
            {
                $this->extensions = [
                    FirstExtension::class => new FirstExtension(),
                    SecondExtension::class => new SecondExtension(),
                ];
            }
        };

        $tester = new CommandTester(new ExtensionsConfigureCommand($registry, $this->projectDir));
        $this->assertSame(0, $tester->execute($input));
    }

    private function file(string $folder, string $name): string
    {
        return $this->projectDir . '/config/' . $folder . '/extension_' . $name . '.yaml';
    }
}
