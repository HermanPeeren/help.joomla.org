<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests\Controller;

use Joomla\Help\Controller\GuideHelpScreenController;
use Joomla\Help\Guide\GuideClient;
use Joomla\Help\Guide\HelpKeys;
use Joomla\Help\Guide\Joomla3Pages;
use Joomla\Help\Guide\LanguageResolver;
use Joomla\Help\WebApplication;
use Joomla\Input\Input;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Twig\Environment;

final class GuideHelpScreenControllerTest extends TestCase
{
    private const URL = 'https://guide.example/help3/';

    /**
     * @return  array<array<mixed>>
     */
    public static function joomla3(): array
    {
        return [
            ['Help310:Content_Article_Manager', 'Content_Article_Manager.html'],
            ['Help39:Content_Article_Manager', 'Content_Article_Manager.html'],
            ['Help3.x:Content_Article_Manager', 'Content_Article_Manager.html'],
            ['Help38:Users User Notes', 'Users_User_Notes.html'],
            ['Help310:Content_Article_Manager/de', 'Content_Article_Manager.html'],
            ['Help310:Extensions_Extension_Manager_Languages', 'Extensions_Extension_Manager_languages.html'],
        ];
    }

    #[DataProvider('joomla3')]
    public function testRedirectsJoomla3Keys(string $keyref, string $file): void
    {
        $response = $this->request($keyref);

        self::assertSame(302, $response->getStatusCode());
        self::assertSame(self::URL . $file, $response->getHeaderLine('Location'));
    }

    /**
     * @return  array<array<mixed>>
     */
    public static function unknown(): array
    {
        return [
            ['Help310:Menus_Menu_Item_User_Logout'],
            ['Help310:../administrator'],
            ['Help310://evil.example/'],
            ["Help310:Start_Here\r\nX-Test: 1"],
        ];
    }

    #[DataProvider('unknown')]
    public function testUnknownJoomla3KeyIsNotFound(string $keyref): void
    {
        $response = $this->request($keyref);

        self::assertSame(404, $response->getStatusCode());
        self::assertFalse($response->hasHeader('Location'));
        self::assertStringContainsString(self::URL, (string) $response->getBody());
    }

    /**
     * @return  array<array<mixed>>
     */
    public static function others(): array
    {
        return [
            'Joomla 1.5'      => ['Help15:Content', 200, 'eol'],
            'Joomla 2.5'      => ['Help25:Content_Article_Manager', 200, 'eol'],
            'unknown key'     => ['Help62:No_Such_Key', 404, 'guide-missing'],
            'wiki page'       => ['Main_Page', 404, 'guide-missing'],
            'other wiki page' => ['J3.x:Privacy', 404, 'guide-missing'],
            'empty'           => ['', 404, 'guide-missing'],
            'array'           => [['x'], 404, 'guide-missing'],
        ];
    }

    /**
     * @param  string|string[]  $keyref
     */
    #[DataProvider('others')]
    public function testOtherKeysGetAMessage(string|array $keyref, int $status, string $template): void
    {
        $response = $this->request($keyref);

        self::assertSame($status, $response->getStatusCode());
        self::assertFalse($response->hasHeader('Location'));
        self::assertStringStartsWith("helpscreen/$template.html.twig", (string) $response->getBody());
    }

    public function testAllListedFilesAreHtmlPages(): void
    {
        $files = json_decode((string) file_get_contents(\dirname(__DIR__, 2) . '/etc/joomla3-help-pages.json'), true);

        self::assertCount(207, $files);

        foreach ($files as $file) {
            self::assertMatchesRegularExpression('/^[\w-]+\.html$/D', $file);
        }
    }

    /**
     * Handle a request.
     *
     * @param  string|string[]  $keyref
     */
    private function request(string|array $keyref): ResponseInterface
    {
        $root     = \dirname(__DIR__, 2);
        $response = null;
        $app      = $this->createStub(WebApplication::class);
        $twig     = $this->createStub(Environment::class);

        $twig->method('render')->willReturnCallback(
            static fn (string $template, array $data): string => $template . ' ' . ($data['overview'] ?? '')
        );
        $app->method('setResponse')->willReturnCallback(
            static function (ResponseInterface $new) use (&$response): void {
                $response = $new;
            }
        );

        $controller = new GuideHelpScreenController(
            new HelpKeys($root . '/etc/help-keys.json'),
            (new \ReflectionClass(GuideClient::class))->newInstanceWithoutConstructor(),
            new LanguageResolver(LanguageResolver::SOURCE_CMS, []),
            new Joomla3Pages($root . '/etc/joomla3-help-pages.json', self::URL),
            $twig
        );
        $controller->setApplication($app);
        $controller->setInput(new Input(['keyref' => $keyref, 'lang' => 'nl']));

        self::assertTrue($controller->execute());
        self::assertInstanceOf(ResponseInterface::class, $response);

        return $response;
    }
}
