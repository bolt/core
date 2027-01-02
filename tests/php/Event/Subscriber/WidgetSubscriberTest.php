<?php

declare(strict_types=1);

namespace Bolt\Tests\Event\Subscriber;

use Bolt\Canonical;
use Bolt\Configuration\Config;
use Bolt\Event\Subscriber\WidgetSubscriber;
use Bolt\Widget\FlocOptOutHeader;
use Bolt\Widget\WidgetInterface;
use Bolt\Widgets;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Twig\Environment;

class WidgetSubscriberTest extends TestCase
{
    public function testDoesNotRegisterFlocOptOutHeaderWhenAllowFlocIsTrue(): void
    {
        $registered = $this->collectRegisteredWidgets(true);

        self::assertNotContains(FlocOptOutHeader::class, $registered);
    }

    public function testRegistersFlocOptOutHeaderWhenAllowFlocIsFalse(): void
    {
        $registered = $this->collectRegisteredWidgets(false);

        self::assertContains(FlocOptOutHeader::class, $registered);
    }

    /**
     * @return list<class-string<WidgetInterface>>
     */
    private function collectRegisteredWidgets(bool $allowFloc): array
    {
        $registered = [];
        $widgets = $this->createMock(Widgets::class);
        $widgets->method('registerWidget')->willReturnCallback(
            static function (WidgetInterface $widget) use (&$registered): void {
                $registered[] = $widget::class;
            }
        );

        $config = $this->createMock(Config::class);
        $config->method('get')->willReturnCallback(
            static fn (string $path, $default = null) => match ($path) {
                'general/headers/allow_floc' => $allowFloc,
                'general/omit_canonical_link' => true,
                'general/headers/powered_by' => false,
                'general/omit_meta_generator_tag' => true,
                'general/maintenance_mode' => false,
                default => $default,
            }
        );

        $subscriber = new WidgetSubscriber(
            $widgets,
            $this->createMock(Canonical::class),
            $config,
            $this->createMock(Environment::class)
        );

        $event = new RequestEvent(
            $this->createMock(HttpKernelInterface::class),
            Request::create('/'),
            HttpKernelInterface::MAIN_REQUEST
        );

        $subscriber->onKernelRequest($event);

        return $registered;
    }
}
