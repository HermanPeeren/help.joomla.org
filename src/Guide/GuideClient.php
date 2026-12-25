<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Guide;

use Joomla\Http\Http;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;

/**
 * Gets pages from the guide and keeps them in the cache
 */
final class GuideClient
{
    /**
     * The path under which the guide has the help pages.
     */
    public const HELP_PATH = 'help-pages-references';

    /**
     * How long a page is kept to be shown when the guide can't be reached, in seconds.
     */
    private const KEEP = 2592000;

    /**
     * How long to wait before the guide is tried again after a failure, in seconds.
     */
    private const RETRY = 60;

    /**
     * The cache key which tells that the guide could not be reached.
     */
    private const OUTAGE = 'guide.outage';

    /**
     * The maximum number of redirects.
     */
    private const MAX_REDIRECTS = 3;

    /**
     * Constructor.
     *
     * @param   Http                    $http      The HTTP connector; it must not follow redirects itself.
     * @param   CacheItemPoolInterface  $cache     The cache.
     * @param   GuidePageParser         $parser    The parser.
     * @param   LoggerInterface         $logger    The logger.
     * @param   string                  $baseUrl   The address of the guide, without a slash at the end.
     * @param   int                     $lifetime  How long a page is shown without asking the guide again, in seconds.
     * @param   int                     $timeout   The maximum duration of a request, in seconds.
     */
    public function __construct(
        private readonly Http $http,
        private readonly CacheItemPoolInterface $cache,
        private readonly GuidePageParser $parser,
        private readonly LoggerInterface $logger,
        private readonly string $baseUrl,
        private readonly int $lifetime = 3600,
        private readonly int $timeout = 8
    ) {
    }

    /**
     * Get the English page for a path.
     *
     * @param   string  $path  The path, without a slash at the start.
     *
     * @return  GuidePage
     *
     * @throws  \RuntimeException
     */
    public function getPage(string $path): GuidePage
    {
        return $this->load($this->baseUrl . '/' . $path);
    }

    /**
     * Get a page in another language. If that fails the page itself is returned.
     *
     * @param   GuidePage  $page      The English page.
     * @param   string     $language  The language tag.
     *
     * @return  GuidePage
     */
    public function getTranslation(GuidePage $page, string $language): GuidePage
    {
        if ($language === $page->language || !isset($page->translations[$language])) {
            return $page;
        }

        try {
            return $this->load($page->translations[$language]);
        } catch (\RuntimeException $e) {
            return $page;
        }
    }

    /**
     * Get the paths of all English help pages.
     *
     * @return  string[]
     *
     * @throws  \RuntimeException
     */
    public function getHelpPaths(): array
    {
        return $this->parser->parseIndex($this->request($this->baseUrl . '/' . self::HELP_PATH), self::HELP_PATH);
    }

    /**
     * Get a page from the cache or from the guide.
     *
     * @param   string  $url  The address.
     *
     * @return  GuidePage
     *
     * @throws  \RuntimeException
     */
    private function load(string $url): GuidePage
    {
        $item  = $this->cache->getItem('guide.page-' . hash('sha256', $url));
        $entry = $item->isHit() ? $item->get() : null;
        $page  = \is_array($entry) && ($entry['page'] ?? null) instanceof GuidePage ? $entry['page'] : null;

        if (\is_array($entry) && $entry['refresh'] > time()) {
            // Without a page this address failed a moment ago
            return $page ?? throw $this->unavailable();
        }

        // Nobody waits for a guide which didn't answer a moment ago, whatever page they ask for
        $outage = $this->cache->getItem(self::OUTAGE);

        if ($outage->isHit()) {
            return $page ?? throw $this->unavailable();
        }

        $refresh = $this->lifetime;

        try {
            $page = $this->parser->parse($this->request($url . '?tmpl=component'), $url);
        } catch (\RuntimeException $e) {
            $this->logger->error('A page could not be fetched from the guide.', ['url' => $url, 'exception' => $e]);

            if ($page === null) {
                $item->set(['page' => null, 'refresh' => time() + self::RETRY]);
                $item->expiresAfter(self::RETRY);

                $this->cache->save($item);

                throw $this->unavailable($e);
            }

            // Show the older version
            $refresh = self::RETRY;
        }

        $item->set(['page' => $page, 'refresh' => time() + $refresh]);
        $item->expiresAfter(self::KEEP);

        $this->cache->save($item);

        return $page;
    }

    /**
     * Get the exception for a page which can't be shown.
     *
     * @param   \Throwable|null  $previous  The cause.
     *
     * @return  \RuntimeException
     */
    private function unavailable(?\Throwable $previous = null): \RuntimeException
    {
        return new \RuntimeException('The help page is not available at the moment. Please try again later.', 503, $previous);
    }

    /**
     * Leave the guide alone for a while.
     *
     * @return  void
     */
    private function rememberOutage(): void
    {
        $this->cache->save($this->cache->getItem(self::OUTAGE)->set(true)->expiresAfter(self::RETRY));
    }

    /**
     * Do a request. Redirects are only followed within the guide.
     *
     * @param   string  $url  The address.
     *
     * @return  string  The body
     *
     * @throws  \RuntimeException
     */
    private function request(string $url): string
    {
        $deadline = microtime(true) + $this->timeout;

        for ($i = 0; $i <= self::MAX_REDIRECTS; $i++) {
            try {
                // All redirects together have to stay within the time
                $response = $this->http->get($url, [], max(1, (int) ceil($deadline - microtime(true))));
            } catch (\RuntimeException $e) {
                $this->rememberOutage();

                throw $e;
            }

            $status = $response->getStatusCode();

            if ($status === 200) {
                return (string) $response->getBody();
            }

            if ($status === 429 || $status >= 500) {
                $this->rememberOutage();
            }

            if (!\in_array($status, [301, 302, 303, 307, 308], true)) {
                throw new \RuntimeException(sprintf('The guide returned status %d.', $status));
            }

            $location = $response->getHeaderLine('Location');

            if (preg_match('!^/[^/\\\\]!', $location)) {
                $location = $this->baseUrl . $location;
            }

            if (!str_starts_with($location, $this->baseUrl . '/')) {
                throw new \RuntimeException('The guide redirects to another site.');
            }

            // Keep asking for the page without the menus
            $url = str_contains($url, '?tmpl=component') && !str_contains($location, 'tmpl=component')
                ? explode('?', $location, 2)[0] . '?tmpl=component'
                : $location;
        }

        throw new \RuntimeException('The guide redirects too many times.');
    }
}
