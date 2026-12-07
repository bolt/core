<?php

declare(strict_types=1);

namespace Bolt\Tests\Command\Fixtures;

use Bolt\Extension\BaseExtension;

/**
 * Lives two levels below `Fixtures/first`, like an extension's entrypoint in `vendor/<vendor>/first/src`:
 * its services and routes files are `extension_first.yaml`.
 */
class FirstExtension extends BaseExtension
{
}
