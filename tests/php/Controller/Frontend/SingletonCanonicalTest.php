<?php

declare(strict_types=1);

namespace Bolt\Tests\Controller\Frontend;

use Bolt\Configuration\Config;
use Bolt\Tests\DbAwareTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

class SingletonCanonicalTest extends DbAwareTestCase
{
    protected function setUp(): void
    {
        // Without a `canonical`, the CanonicalSubscriber chokes on frontend requests.
        $_SERVER['BOLT_CANONICAL'] = $_ENV['BOLT_CANONICAL'] = 'http://localhost';

        parent::setUp();
    }

    protected function tearDown(): void
    {
        unset($_SERVER['BOLT_CANONICAL'], $_ENV['BOLT_CANONICAL']);

        parent::tearDown();
    }

    #[DataProvider('urlProvider')]
    public function testCanonical(string $homepage, string $url, string $expected): void
    {
        // The `homepage` ContentType is a regular singleton when something else is the homepage.
        $config = self::getContainer()->get(Config::class);
        (new ReflectionProperty(Config::class, 'data'))->getValue($config)->get('general')->put('homepage', $homepage);

        $crawler = $this->client->request('GET', $url);

        $this->assertResponseIsSuccessful();
        $this->assertSame($expected, $crawler->filter('link[rel="canonical"]')->attr('href'));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function urlProvider(): iterable
    {
        yield 'record URL' => ['pages', '/homepage/1', 'http://localhost/homepage'];
        yield 'URL without slug' => ['pages', '/homepage', 'http://localhost/homepage'];
        yield 'localized record URL' => ['pages', '/nl/homepage/1', 'http://localhost/nl/homepage'];
        yield 'localized URL without slug' => ['pages', '/nl/homepage', 'http://localhost/nl/homepage'];
        yield 'homepage' => ['homepage', '/homepage', 'http://localhost/'];
    }
}
