<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests\Guide;

use Joomla\Help\Guide\GuideClient;
use Joomla\Help\Guide\GuidePageParser;
use Joomla\Http\Http;
use Laminas\Diactoros\Response;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;

final class GuideClientTest extends TestCase
{
    /**
     * @var string[]
     */
    private array $requests = [];

    /**
     * @param  array<string, array{0: int, 1: string, 2?: array<non-empty-string, string>}>  $responses  Status, body and headers by address
     */
    private function client(array &$responses, ?CacheItemPoolInterface $cache = null, int $lifetime = 3600): GuideClient
    {
        $http = $this->createStub(Http::class);
        $http->method('get')->willReturnCallback(function (string $url) use (&$responses): Response {
            $this->requests[]          = $url;
            [$status, $body, $headers] = ($responses[$url] ?? [404, '']) + [2 => []];
            $response                  = new Response('php://memory', $status, $headers);
            $response->getBody()->write($body);
            $response->getBody()->rewind();

            return $response;
        });

        return new GuideClient($http, $cache ?? new ArrayAdapter(), new GuidePageParser('https://g.example'), new NullLogger(), 'https://g.example', $lifetime);
    }

    private function html(string $text, string $lang = 'en-gb'): string
    {
        return '<html lang="' . $lang . '"><head><link rel="alternate" hreflang="en-GB" href="https://g.example/a">'
            . '<link rel="alternate" hreflang="de-DE" href="https://g.example/de/b"></head><body>'
            . '<div class="com-content-article__body">' . $text . '</div></body></html>';
    }

    public function testTranslationIsFoundThroughThePageAndCached(): void
    {
        $responses = [
            'https://g.example/a?tmpl=component'    => [200, $this->html('English')],
            'https://g.example/de/b?tmpl=component' => [200, $this->html('Deutsch', 'de-de')],
        ];
        $client = $this->client($responses);

        for ($i = 0; $i < 2; $i++) {
            $page = $client->getTranslation($client->getPage('a'), 'de-DE');

            self::assertSame('Deutsch', $page->content);
            self::assertSame('de-DE', $page->language);
        }

        self::assertCount(2, $this->requests);
    }

    public function testEnglishIfTheTranslationFails(): void
    {
        $responses = ['https://g.example/a?tmpl=component' => [200, $this->html('English')]];
        $client    = $this->client($responses);

        self::assertSame('English', $client->getTranslation($client->getPage('a'), 'de-DE')->content);
    }

    public function testOlderVersionIfTheGuideFails(): void
    {
        $responses = ['https://g.example/a?tmpl=component' => [200, $this->html('English')]];
        $client    = $this->client($responses, null, -1);

        $client->getPage('a');
        $responses = [];


        for ($i = 0; $i < 2; $i++) {
            self::assertSame('English', $client->getPage('a')->content);
        }

        self::assertCount(2, $this->requests, 'The guide is not asked again immediately after a failure');
    }

    public function testErrorWithoutAnOlderVersion(): void
    {
        $responses = [];

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionCode(503);
        $this->client($responses)->getPage('a');
    }

    public function testGuideIsNotAskedAgainRightAfterAFailure(): void
    {
        $responses = [];
        $client    = $this->client($responses);

        for ($i = 0; $i < 3; $i++) {
            try {
                $client->getPage('a');
                self::fail('No exception');
            } catch (\RuntimeException $e) {
                self::assertSame(503, $e->getCode());
            }
        }

        self::assertCount(1, $this->requests);
    }

    public function testOtherPagesAreNotAskedDuringAnOutage(): void
    {
        $responses = ['https://g.example/a?tmpl=component' => [503, '']];
        $client    = $this->client($responses);

        foreach (['a', 'b', 'c'] as $path) {
            try {
                $client->getPage($path);
                self::fail('No exception');
            } catch (\RuntimeException $e) {
                self::assertSame(503, $e->getCode());
            }
        }

        self::assertCount(1, $this->requests);
    }

    public function testAMissingPageIsNoOutage(): void
    {
        $responses = ['https://g.example/b?tmpl=component' => [200, $this->html('Other')]];
        $client    = $this->client($responses);

        try {
            $client->getPage('a');
            self::fail('No exception');
        } catch (\RuntimeException $e) {
            self::assertSame('Other', $client->getPage('b')->content);
        }
    }

    public function testRedirectWithinTheGuide(): void
    {
        $responses = [
            'https://g.example/a?tmpl=component'   => [301, '', ['Location' => '/new']],
            'https://g.example/new?tmpl=component' => [200, $this->html('Moved')],
        ];

        self::assertSame('Moved', $this->client($responses)->getPage('a')->content);
    }

    public function testNoRedirectToAnotherSite(): void
    {
        foreach (['https://other.example/', '//other.example/', 'https://g.example.other.example/', '/\\other.example'] as $location) {
            $this->requests = [];
            $responses      = ['https://g.example/a?tmpl=component' => [302, '', ['Location' => $location]]];

            try {
                $this->client($responses)->getPage('a');
                self::fail('No exception for ' . $location);
            } catch (\RuntimeException $e) {
                self::assertCount(1, $this->requests, $location);
            }
        }
    }

    public function testRedirectLoopStops(): void
    {
        $responses = ['https://g.example/a?tmpl=component' => [302, '', ['Location' => '/a']]];

        try {
            $this->client($responses)->getPage('a');
            self::fail('No exception');
        } catch (\RuntimeException $e) {
            self::assertCount(4, $this->requests);
        }
    }
}
