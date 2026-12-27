<?php

declare(strict_types=1);

namespace Bolt\Tests\Utils;

use Bolt\Canonical;
use Bolt\Configuration\Config;
use Bolt\Configuration\Content\ContentType;
use Bolt\Entity\Content;
use Bolt\Twig\LocaleExtension;
use Bolt\Utils\ContentHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\RequestStack;

class ContentHelperTest extends TestCase
{
    private const LISTING = ['listing_locale', ['contentTypeSlug' => 'contact', '_locale' => 'en']];
    private const HOMEPAGE = ['homepage_locale', ['_locale' => 'en']];

    /**
     * @param array<string, mixed> $definition
     * @param array{string, array<string, string>} $expected
     */
    #[DataProvider('canonicalProvider')]
    public function testCanonicalPath(array $definition, string $homepage, array $expected): void
    {
        $content = $this->createMock(Content::class);
        $content->method('getDefinition')->willReturn(new ContentType($definition + [
            'singleton' => true,
            'viewless_listing' => false,
            'record_route' => 'record',
        ]));
        $content->method('getContentTypeSlug')->willReturn('contact');
        $content->method('getContentTypeSingularSlug')->willReturn('contact');
        $content->method('getSlug')->willReturn('contact-2');

        $config = $this->createMock(Config::class);
        $config->method('get')->willReturnCallback(static fn (string $path): ?string => $path === 'general/homepage' ? $homepage : null);

        $canonical = $this->createMock(Canonical::class);
        $canonical->expects($this->once())->method('setPath')->with(...$expected);

        $helper = new ContentHelper($canonical, new RequestStack(), $config, $this->createMock(LocaleExtension::class));
        $helper->setCanonicalPath($content, 'en');
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, array{string, array<string, string>}}>
     */
    public static function canonicalProvider(): iterable
    {
        yield 'singleton' => [[], 'homepage', self::LISTING];
        yield 'localized singleton' => [['record_route' => 'record_locale'], 'homepage', self::LISTING];
        yield 'singleton as homepage' => [[], 'contact', self::HOMEPAGE];
        yield 'singleton with a viewless listing' => [['viewless_listing' => true], 'homepage', self::record('record')];
        yield 'singleton with a custom route' => [['record_route' => 'contact_page'], 'homepage', self::record('contact_page')];
        yield 'not a singleton' => [['singleton' => false], 'homepage', self::record('record')];
    }

    /**
     * @return array{string, array<string, string>}
     */
    private static function record(string $route): array
    {
        return [$route, ['contentTypeSlug' => 'contact', 'slugOrId' => 'contact-2', '_locale' => 'en']];
    }
}
