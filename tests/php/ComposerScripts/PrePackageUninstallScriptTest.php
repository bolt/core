<?php

declare(strict_types=1);

namespace Bolt\Tests\ComposerScripts;

use Bolt\ComposerScripts\PrePackageUninstallScript;
use Composer\DependencyResolver\Operation\InstallOperation;
use Composer\DependencyResolver\Operation\UninstallOperation;
use Composer\Package\Package;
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

    public function testAnUninstalledLibraryIsNoExtension(): void
    {
        $package = new Package('acme/some-library', '1.0.0.0', '1.0.0');

        $this->assertNull(PrePackageUninstallScript::getExtensionToRemove(new UninstallOperation($package)));
    }

    public function testOnlyUninstallsCount(): void
    {
        $package = new Package('acme/some-extension', '1.0.0.0', '1.0.0');
        $package->setType('bolt-extension');
        $package->setExtra(['entrypoint' => 'Acme\\SomeExtension\\Extension']);

        $this->assertNull(PrePackageUninstallScript::getExtensionToRemove(new InstallOperation($package)));
    }
}
