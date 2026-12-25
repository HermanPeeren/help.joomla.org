<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests;

use Joomla\Application\Controller\ControllerResolverInterface;
use Joomla\Event\Dispatcher;
use Joomla\Help\EventListener\ErrorSubscriber;
use Joomla\Help\EventListener\SecurityHeadersSubscriber;
use Joomla\Help\WebApplication;
use Joomla\Input\Input;
use Joomla\Registry\Registry;
use Joomla\Router\Exception\MethodNotAllowedException;
use Joomla\Router\ResolvedRoute;
use Joomla\Router\RouterInterface;
use Laminas\Diactoros\Response\HtmlResponse;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

/**
 * Runs whole requests, with the real templates
 */
final class WebApplicationTest extends TestCase
{
    private TestHandler $log;

    private string $path = '';

    /**
     * @param  array<string, mixed>  $config
     */
    private function request(string $route, ?\Throwable $error = null, array $config = []): WebApplication
    {
        $this->log = new TestHandler();
        $twig      = new Environment(new FilesystemLoader(\dirname(__DIR__) . '/templates'));
        $router    = $this->createStub(RouterInterface::class);
        $resolver  = $this->createStub(ControllerResolverInterface::class);
        $events    = new Dispatcher();

        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => '/media/' . $path));
        $twig->addFunction(new TwigFunction('sri', static fn (string $path): string => ''));
        $twig->addGlobal('system_debug', false);

        $events->addSubscriber(new ErrorSubscriber($twig, new Logger('test', [$this->log])));
        $events->addSubscriber(new SecurityHeadersSubscriber('https://guide.example', (string) ($config['report'] ?? '')));

        $app = new class ($resolver, $router, new Input([]), new Registry(['site_uri' => 'https://help.example/'])) extends WebApplication {
            protected function checkConnectionAlive()
            {
                return true;
            }
        };
        $app->set('uri.route', $route);
        $app->setDispatcher($events);

        $router->method('parseRoute')->willReturnCallback(function (string $path): ResolvedRoute {
            $this->path = $path;

            return new ResolvedRoute('test', [], '/');
        });
        $resolver->method('resolve')->willReturn(static function () use ($app, $error): void {
            if ($error !== null) {
                throw $error;
            }

            $app->setResponse(new HtmlResponse('ok'));
        });

        ob_start();
        @$app->execute();
        ob_end_clean();

        return $app;
    }

    /**
     * @return  array<string, array{string, string}>
     */
    public static function routes(): array
    {
        return [
            'normal'           => ['proxy?keyref=Help62:Articles', '/proxy'],
            'home'             => ['', '/'],
            'only a query'     => ['?task=findkey', '/'],
            'slashes at start' => ['//proxy?keyref=x', '/proxy'],
            'slashes'          => ['proxy//index.php', '/proxy/index.php'],
            'like a host name' => ['//evil.example/x', '/evil.example/x'],
        ];
    }

    #[DataProvider('routes')]
    public function testPathForTheRouter(string $route, string $path): void
    {
        $this->request($route);

        self::assertSame($path, $this->path);
    }

    /**
     * @return  array<string, array{\Throwable, int, bool}>
     */
    public static function errors(): array
    {
        $secret = 'Secret <b>detail</b> in C:/www/site/File.php';

        return [
            'wrong method'     => [new MethodNotAllowedException(['GET', 'HEAD'], $secret, 405), 405, false],
            'not found'        => [new \RuntimeException($secret, 404), 404, false],
            'guide is down'    => [new \RuntimeException($secret, 503), 503, false],
            'internal error'   => [new \TypeError($secret), 500, true],
            'not an HTTP code' => [new \RuntimeException($secret, 42), 500, true],
        ];
    }

    #[DataProvider('errors')]
    public function testErrorsShowNoDetails(\Throwable $error, int $status, bool $isLoggedAsError): void
    {
        $response = $this->request('proxy', $error)->getResponse();
        $body     = (string) $response->getBody();

        self::assertSame($status, $response->getStatusCode());
        self::assertStringContainsString('<h1>', $body);
        self::assertStringNotContainsString('Secret', $body);
        self::assertStringNotContainsString('File.php', $body);
        self::assertStringNotContainsString('Exception', $body);
        self::assertSame($isLoggedAsError, $this->log->hasErrorRecords());
        self::assertNotSame($isLoggedAsError, $this->log->hasInfoRecords());
    }

    public function testEveryResponseHasTheSecurityHeaders(): void
    {
        foreach ([null, new \RuntimeException('', 500)] as $error) {
            $response = $this->request('proxy', $error)->getResponse();
            $policy   = $response->getHeaderLine('Content-Security-Policy');

            self::assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
            self::assertStringStartsWith("default-src 'none'; script-src 'self';", $policy);
            self::assertStringContainsString("style-src 'self' https://guide.example ", $policy);
            self::assertStringNotContainsString('unsafe', $policy);
            self::assertStringNotContainsString('report-uri', $policy);
        }

        $policy = $this->request('proxy', null, ['report' => 'https://report.example/x'])->getResponse()->getHeaderLine('Content-Security-Policy');

        self::assertStringEndsWith('; report-uri https://report.example/x', $policy);
    }

    public function testTemplatesHaveNoInlineCode(): void
    {
        foreach (glob(\dirname(__DIR__) . '/templates/{,*/}*.twig', GLOB_BRACE) ?: [] as $file) {
            self::assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)|<style|\son[a-z]+=|\sstyle=/i', (string) file_get_contents($file), $file);
        }
    }
}
