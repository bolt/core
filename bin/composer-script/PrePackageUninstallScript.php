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

        // Without an entrypoint, `--remove-services` would remove the files of all extensions: those
        // are needed to boot Bolt, and nothing would put them back.
        if ($extension === null) {
            return;
        }

        parent::init('Running composer "pre-package-uninstall" scripts');

        self::runConsole(['extensions:configure', '--remove-services=' . $extension, '--ansi']);
    }

    /**
     * The entrypoint of the package the operation uninstalls, or null when there is none. Whether it
     * belongs to a Bolt extension is for `extensions:configure` to check, against the ExtensionRegistry.
     */
    public static function getExtensionToRemove(OperationInterface $operation): ?string
    {
        if (! $operation instanceof UninstallOperation) {
            return null;
        }

        $entrypoint = $operation->getPackage()->getExtra()['entrypoint'] ?? null;

        return is_string($entrypoint) ? $entrypoint : null;
    }
}
