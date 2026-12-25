<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests\Guide;

use Joomla\Help\Guide\GuidePageParser;
use PHPUnit\Framework\TestCase;

final class GuidePageParserTest extends TestCase
{
    private function page(string $body, string $head = '', string $html = 'lang="pt-br" dir="ltr"'): string
    {
        return '<!DOCTYPE html><html ' . $html . '><head><title>Site</title>' . $head . '</head><body>'
            . '<div class="com-content-article item-page"><h1> Artigos: Edição &amp; mais </h1>'
            . '<div class="com-content-article__body">' . $body . '</div></div><p>menu</p></body></html>';
    }

    private function parse(string $html): \Joomla\Help\Guide\GuidePage
    {
        return (new GuidePageParser('https://guide.example'))->parse($html, 'https://guide.example/a');
    }

    public function testArticle(): void
    {
        $page = $this->parse($this->page(
            '<h2>Descrição</h2><p>Olá <i class="fa-solid fa-sort"></i></p>',
            '<link href="https://guide.example/pt-br/artigos?tmpl=component" rel="alternate" hreflang="pt-BR">'
            . '<link href="https://guide.example/articles" rel="alternate" hreflang="en-GB">'
            . '<link href="https://guide.example/articles" rel="alternate" hreflang="x-default">'
            . '<link href="https://evil.example/de" rel="alternate" hreflang="de-DE">'
            . '<link href="https://guide.example.evil.example/nl" rel="alternate" hreflang="nl-NL">'
            . '<link href="/media/custom.css?1" rel="stylesheet"><link href="https://cdn.joomla.org/t.css" rel="stylesheet">'
            . '<link href="https://fonts.googleapis.com/x" rel="stylesheet">'
        ));

        self::assertSame('Artigos: Edição & mais', $page->title);
        self::assertSame('<h2>Descrição</h2><p>Olá <i class="fa-solid fa-sort"></i></p>', html_entity_decode($page->content));
        self::assertSame('pt-BR', $page->language);
        self::assertSame(
            ['pt-BR' => 'https://guide.example/pt-br/artigos', 'en-GB' => 'https://guide.example/articles'],
            $page->translations
        );
        self::assertSame(['https://guide.example/media/custom.css?1', 'https://cdn.joomla.org/t.css'], $page->stylesheets);
    }

    public function testAddresses(): void
    {
        $content = $this->parse($this->page(
            '<a href="/de/x">1</a><a href="#top">2</a><img src="images/a.png" alt="A"><a href="https://joomla.org">3</a>'
        ))->content;

        self::assertStringContainsString('href="https://guide.example/de/x" target="_blank" rel="noopener noreferrer"', $content);
        self::assertStringContainsString('<a href="#top">2</a>', $content);
        self::assertStringContainsString('<img src="https://guide.example/images/a.png" alt="A">', $content);
    }

    public function testOnlyAllowedHtmlIsKept(): void
    {
        $content = $this->parse($this->page(
            '<script>bad()</script><p onclick="bad()" style="x" class="ok">a</p><iframe src="https://bad"></iframe>'
            . '<form action="/x"><input name="y"></form><svg onload="bad()"><script>bad()</script></svg><!-- bad -->'
            . '<a href="javascript:bad()">b</a><a href=" java&#10;script:bad()">c</a><a href="data:text/html,bad">d</a>'
            . '<img src="x" onerror="bad()"><custom-tag onclick="bad()"><b>kept</b></custom-tag>'
        ))->content;

        self::assertStringNotContainsStringIgnoringCase('bad', $content);
        self::assertStringNotContainsString('style', $content);
        self::assertStringContainsString('<p class="ok">a</p>', $content);
        self::assertStringContainsString('<b>kept</b>', $content);
        self::assertStringNotContainsString('custom-tag', $content);
    }

    public function testRightToLeft(): void
    {
        self::assertSame('rtl', $this->parse($this->page('<p>x</p>', '', 'lang="fa-ir" dir="rtl"'))->direction);
    }

    public function testPageWithoutArticle(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->parse('<html><body>Error</body></html>');
    }
}
