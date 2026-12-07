<?php

declare(strict_types=1);

namespace Bolt\ComposerScripts;

use Composer\DependencyResolver\Operation\OperationInterface;
use Composer\DependencyResolver\Operation\UninstallOperation;
use Composer\Installer\PackageEvent;

class PrePackageUninstallScript extends Script
{
    public static function execute(PackageEvent $event): void
    {
        $extension = self::getExtensionToRemove($event->getOperation());

        // Only an extension has services and routes files, and only its own may go: the other
        // extensions' files are needed to boot Bolt, and nothing would put them back.
        if ($extension === null) {
            return;
        }

        parent::init('Running composer "pre-package-uninstall" scripts');

        self::runConsole(['extensions:configure', '--remove-services=' . $extension, '--ansi']);
    }

    /**
     * The entrypoint of the Bolt extension the operation uninstalls, or null when it uninstalls something else.
     */
    public static function getExtensionToRemove(OperationInterface $operation): ?string
    {
        if (! $operation instanceof UninstallOperation) {
            return null;
        }

        $package = $operation->getPackage();
        $entrypoint = $package->getExtra()['entrypoint'] ?? null;

        return $package->getType() === 'bolt-extension' && is_string($entrypoint) ? $entrypoint : null;
    }
}
