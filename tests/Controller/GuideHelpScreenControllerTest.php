<?php

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests\Controller;

use Joomla\Help\Controller\GuideHelpScreenController;
use Joomla\Help\Controller\HelpScreenController;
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
        foreach ([true, false] as $guideEnabled) {
            $response = $this->request($keyref, $guideEnabled, true);

            self::assertSame(302, $response?->getStatusCode());
            self::assertSame(self::URL . $file, $response->getHeaderLine('Location'));
        }
    }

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
        $response = $this->request($keyref, false, true);

        self::assertSame(404, $response?->getStatusCode());
        self::assertFalse($response->hasHeader('Location'));
        self::assertStringContainsString(self::URL, (string) $response->getBody());
    }

    public function testJoomla3StaysOnTheWikiByDefault(): void
    {
        self::assertNull($this->request('Help310:Content_Article_Manager', true, false));
        self::assertNull($this->request('Help310:Content_Article_Manager', false, false));
    }

    public function testOtherKeysAreNotAffected(): void
    {
        self::assertNull($this->request('Help25:Content_Article_Manager', true, true));
        self::assertNull($this->request('Help62:Articles', false, true));
        self::assertNull($this->request('Main_Page', true, true));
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
     * Handle a request. Returns null when it is left to the wiki controller.
     */
    private function request(string $keyref, bool $guideEnabled, bool $static): ?ResponseInterface
    {
        $root     = \dirname(__DIR__, 2);
        $response = null;
        $wiki     = $this->createStub(HelpScreenController::class);
        $app      = $this->createStub(WebApplication::class);
        $twig     = $this->createStub(Environment::class);

        $wiki->method('execute')->willReturn(true);
        $twig->method('render')->willReturnCallback(
            static fn (string $template, array $data): string => $template . ' ' . ($data['overview'] ?? '')
        );
        $app->method('setResponse')->willReturnCallback(
            static function (ResponseInterface $new) use (&$response): void {
                $response = $new;
            }
        );

        $controller = new GuideHelpScreenController(
            $wiki,
            new HelpKeys($root . '/etc/help-keys.json'),
            (new \ReflectionClass(GuideClient::class))->newInstanceWithoutConstructor(),
            new LanguageResolver(LanguageResolver::SOURCE_CMS, []),
            $twig,
            $guideEnabled,
            $static ? new Joomla3Pages($root . '/etc/joomla3-help-pages.json', self::URL) : null
        );
        $controller->setApplication($app);
        $controller->setInput(new Input(['keyref' => $keyref, 'lang' => 'nl']));

        self::assertTrue($controller->execute());

        return $response;
    }
}
