<?php

declare(strict_types=1);

use Rector\Caching\ValueObject\Storage\FileCacheStorage;
use Rector\Config\RectorConfig;

return RectorConfig::configure()
    ->withCache('./var/cache/rector', FileCacheStorage::class)
    ->withPaths(['./src'])
    ->withImportNames(removeUnusedImports: false)
    ->withParallel(timeoutSeconds: 180, jobSize: 10)
    ->withSymfonyContainerXml(__DIR__ . '/var/cache/dev/Bolt_KernelDevDebugContainer.xml')
    ->withSymfonyContainerPhp(__DIR__ . '/tests/rector/symfony-container.php')
    ->withPhpSets()
    ->withPreparedSets(
        typeDeclarations: true,
        symfonyCodeQuality: true,
    )
    ->withComposerBased(
        twig: true,
        doctrine: true,
        phpunit: true,
        symfony: true,
    )
    ->withSkip([
        Rector\Php80\Rector\Class_\ClassPropertyAssignToConstructorPromotionRector::class => [
            'src/Entity/Relation.php',
            'src/Entity/ResetPasswordRequest.php',
        ],
        // Rules added to the configured sets after rector 2.2.11, not applied yet
        Rector\Php74\Rector\If_\IfToNullCoalescingAssignRector::class,
        Rector\Php80\Rector\NotIdentical\MbStrContainsRector::class,
        Rector\Symfony\CodeQuality\Rector\Class_\EventSubscriberMethodReturnVoidRector::class,
        Rector\Symfony\CodeQuality\Rector\Class_\EventSubscriberToAttributeRector::class,
        Rector\Symfony\Symfony61\Rector\Attribute\RouteRequirementStringToConstantRector::class,
        // Existing rules that match more code since rector 2.2.11, not applied yet
        Rector\TypeDeclaration\Rector\ArrowFunction\AddArrowFunctionReturnTypeRector::class => [
            'src/Twig/FieldExtension.php',
        ],
        Rector\TypeDeclaration\Rector\ClassMethod\AddMethodCallBasedStrictParamTypeRector::class => [
            'src/Utils/FlagMaster.php',
        ],
        Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictNativeCallRector::class => [
            'src/Entity/Field/FilelistField.php',
            'src/Entity/Field/ImagelistField.php',
        ],
        Rector\TypeDeclaration\Rector\ClassMethod\ReturnTypeFromStrictTypedCallRector::class => [
            'src/Entity/Field/FilelistField.php',
            'src/Entity/Field/ImagelistField.php',
        ],
        Rector\TypeDeclaration\Rector\ClassMethod\ReturnUnionTypeRector::class => [
            'src/Entity/Field/FilelistField.php',
            'src/Entity/Field/ImagelistField.php',
        ],
        Rector\TypeDeclaration\Rector\FuncCall\AddArrayFunctionClosureParamTypeRector::class => [
            'src/Utils/Recursion.php',
        ],
    ]);
