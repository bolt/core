<?php

declare(strict_types=1);

namespace Bolt\Tests\Command\Fixtures;

use Bolt\Extension\BaseExtension;

/**
 * Lives two levels below `Fixtures/second`, like an extension's entrypoint in `vendor/<vendor>/second/src`:
 * its services and routes files are `extension_second.yaml`.
 */
class SecondExtension extends BaseExtension
{
}
