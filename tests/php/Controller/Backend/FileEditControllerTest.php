<?php

declare(strict_types=1);

namespace Bolt\Tests\Controller\Backend;

use Bolt\Configuration\Config;
use Bolt\Controller\Backend\FileEditController;
use Bolt\Controller\TwigAwareController;
use Bolt\Repository\MediaRepository;
use Bolt\Utils\Sanitiser;
use Doctrine\ORM\EntityManagerInterface;
use Illuminate\Support\Collection;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\DependencyInjection\Container;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

class FileEditControllerTest extends TestCase
{
    private string $tempDir;
    private Filesystem $filesystem;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->tempDir = sys_get_temp_dir() . '/bolt-file-edit-test-' . bin2hex(random_bytes(6));
        $this->filesystem->mkdir($this->tempDir . '/config');
        $this->filesystem->mkdir($this->tempDir . '/files');
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->tempDir);
    }

    public function testSaveAllowsYamlAndYmlInConfigLocationWithoutAcceptFileTypes(): void
    {
        foreach (['yaml', 'yml'] as $extension) {
            $session = new Session(new MockArraySessionStorage());
            $controller = $this->createController($session, ['twig', 'html', 'png']);
            $file = "site.{$extension}";
            $payload = "sitename: Example\n";

            $response = $controller->save(
                $this->createSaveRequest('config', $file, $payload, $session),
                $this->createUrlGenerator()
            );

            self::assertInstanceOf(RedirectResponse::class, $response);
            self::assertSame('/bolt/file-edit/config?file=' . $file, $response->getTargetUrl());
            self::assertSame(['editfile.updated_successfully'], $session->getFlashBag()->get('success'));
            self::assertSame([], $session->getFlashBag()->get('warning'));
            self::assertSame($payload, file_get_contents($this->tempDir . '/config/' . $file));
        }
    }

    public function testSaveRejectsYamlOutsideConfigLocationWhenNotInAcceptFileTypes(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $controller = $this->createController($session, ['twig', 'html', 'png']);

        $response = $controller->save(
            $this->createSaveRequest('files', 'data.yaml', "foo: bar\n", $session),
            $this->createUrlGenerator()
        );

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('/bolt', $response->getTargetUrl());
        self::assertSame(['You are not allowed to do that.'], $session->getFlashBag()->get('warning'));
        self::assertFileDoesNotExist($this->tempDir . '/files/data.yaml');
    }

    public function testSaveRejectsPathTraversalForYamlInConfigLocation(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $controller = $this->createController($session, ['twig', 'html', 'png']);

        $response = $controller->save(
            $this->createSaveRequest('config', '../outside.yaml', "foo: bar\n", $session),
            $this->createUrlGenerator()
        );

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('/bolt', $response->getTargetUrl());
        self::assertSame(['You are not allowed to do that.'], $session->getFlashBag()->get('warning'));
        self::assertFileDoesNotExist($this->tempDir . '/outside.yaml');
    }

    public function testSaveRejectsNonYamlExtensionInConfigLocationWhenNotAllowed(): void
    {
        $session = new Session(new MockArraySessionStorage());
        $controller = $this->createController($session, ['twig', 'html', 'png']);

        $response = $controller->save(
            $this->createSaveRequest('config', 'shell.php', "<?php echo 1;\n", $session),
            $this->createUrlGenerator()
        );

        self::assertInstanceOf(RedirectResponse::class, $response);
        self::assertSame('/bolt', $response->getTargetUrl());
        self::assertSame(['You are not allowed to do that.'], $session->getFlashBag()->get('warning'));
        self::assertFileDoesNotExist($this->tempDir . '/config/shell.php');
    }

    /**
     * @param string[] $acceptFileTypes
     */
    private function createController(Session $session, array $acceptFileTypes): FileEditController
    {
        $controller = new FileEditController(
            $this->createMock(MediaRepository::class),
            $this->createMock(EntityManagerInterface::class)
        );

        $csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('isTokenValid')->willReturn(true);
        $controller->setCsrfTokenManager($csrfTokenManager);

        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn(true);

        $router = $this->createMock(RouterInterface::class);
        $router->method('generate')->willReturn('/bolt');

        $request = Request::create('/bolt/file-edit/config', Request::METHOD_POST);
        $request->setSession($session);
        $requestStack = new RequestStack();
        $requestStack->push($request);

        $container = new Container();
        $container->set('security.authorization_checker', $authorizationChecker);
        $container->set('router', $router);
        $container->set('request_stack', $requestStack);
        $controller->setContainer($container);

        $config = $this->createMock(Config::class);
        $config->method('getFileTypes')->willReturn(new Collection($acceptFileTypes));
        $config->method('getPath')->willReturnCallback(
            function (string $path, bool $absolute = true, ?string $additional = null): string {
                $base = match ($path) {
                    'config' => $this->tempDir . '/config',
                    'files' => $this->tempDir . '/files',
                    default => $path,
                };

                return $additional === null ? $base : $base . '/' . $additional;
            }
        );

        (new ReflectionProperty(TwigAwareController::class, 'config'))->setValue($controller, $config);
        $sanitiser = $this->createMock(Sanitiser::class);
        $sanitiser->method('clean')->willReturnArgument(0);
        (new ReflectionProperty(TwigAwareController::class, 'sanitiser'))->setValue($controller, $sanitiser);

        return $controller;
    }

    private function createSaveRequest(string $location, string $file, string $contents, Session $session): Request
    {
        $request = Request::create(
            "/bolt/file-edit/{$location}",
            Request::METHOD_POST,
            [
                '_csrf_token' => 'valid',
                'location' => $location,
                'file' => $file,
                'editfile' => $contents,
            ]
        );
        $request->setSession($session);

        return $request;
    }

    private function createUrlGenerator(): UrlGeneratorInterface
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(
            static fn (string $name, array $parameters = []): string => $name === 'bolt_file_edit'
                ? '/bolt/file-edit/' . $parameters['location'] . '?file=' . $parameters['file']
                : '/bolt'
        );

        return $urlGenerator;
    }
}
