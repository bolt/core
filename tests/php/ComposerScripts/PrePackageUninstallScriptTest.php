<?php

declare(strict_types=1);

namespace Bolt\Tests\ComposerScripts;

use Bolt\ComposerScripts\PrePackageUninstallScript;
use Composer\DependencyResolver\Operation\InstallOperation;
use Composer\DependencyResolver\Operation\UninstallOperation;
use Composer\Package\Package;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PrePackageUninstallScriptTest extends TestCase
{
    public function testAnUninstalledExtensionNamesItsEntrypoint(): void
    {
        $package = new Package('acme/some-extension', '1.0.0.0', '1.0.0');
        $package->setType('bolt-extension');
        $package->setExtra(['entrypoint' => 'Acme\\SomeExtension\\Extension']);

        $this->assertSame('Acme\\SomeExtension\\Extension', PrePackageUninstallScript::getExtensionToRemove(new UninstallOperation($package)));
    }

    public function testThePackageTypeDoesNotMatter(): void
    {
        $package = new Package('acme/some-extension', '1.0.0.0', '1.0.0');
        $package->setType('library');
        $package->setExtra(['entrypoint' => 'Acme\\SomeExtension\\Extension']);

        $this->assertSame('Acme\\SomeExtension\\Extension', PrePackageUninstallScript::getExtensionToRemove(new UninstallOperation($package)));
    }

    /**
     * @param array<string, mixed> $extra
     */
    #[DataProvider('extraWithoutAnEntrypoint')]
    public function testAPackageWithoutAnEntrypointNamesNothing(string $type, array $extra): void
    {
        $package = new Package('acme/some-package', '1.0.0.0', '1.0.0');
        $package->setType($type);
        $package->setExtra($extra);

        $this->assertNull(PrePackageUninstallScript::getExtensionToRemove(new UninstallOperation($package)));
    }

    /**
     * @return iterable<string, array{string, array<string, mixed>}>
     */
    public static function extraWithoutAnEntrypoint(): iterable
    {
        yield 'library without extra' => ['library', []];
        yield 'library with other extra' => ['library', ['branch-alias' => ['dev-main' => '1.x-dev']]];
        yield 'extension without an entrypoint' => ['bolt-extension', []];
        yield 'entrypoint that is null' => ['library', ['entrypoint' => null]];
        yield 'entrypoint that is not a class name' => ['library', ['entrypoint' => ['main.js']]];
    }

    public function testOnlyUninstallsCount(): void
    {
        $package = new Package('acme/some-extension', '1.0.0.0', '1.0.0');
        $package->setType('bolt-extension');
        $package->setExtra(['entrypoint' => 'Acme\\SomeExtension\\Extension']);

        $this->assertNull(PrePackageUninstallScript::getExtensionToRemove(new InstallOperation($package)));
    }
}
