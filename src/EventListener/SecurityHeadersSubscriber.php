<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\EventListener;

use Joomla\Application\ApplicationEvents;
use Joomla\Application\Event\ApplicationEvent;
use Joomla\Application\WebApplicationInterface;
use Joomla\Event\SubscriberInterface;

/**
 * Adds the security headers to every response of the application
 */
final class SecurityHeadersSubscriber implements SubscriberInterface
{
    /**
     * Constructor.
     *
     * @param   string  $guideUrl   The address of the guide.
     * @param   string  $reportUrl  The address to which browsers report violations; empty for no reports.
     * @param   bool    $debug      Is the debug bar shown? It needs inline scripts.
     */
    public function __construct(
        private readonly string $guideUrl,
        private readonly string $reportUrl = '',
        private readonly bool $debug = false
    ) {
    }

    /**
     * Returns an array of events this subscriber will listen to.
     *
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [ApplicationEvents::BEFORE_RESPOND => 'addHeaders'];
    }

    /**
     * Add the headers.
     *
     * @param   ApplicationEvent  $event  The event.
     *
     * @return  void
     */
    public function addHeaders(ApplicationEvent $event): void
    {
        $application = $event->getApplication();

        if (!$application instanceof WebApplicationInterface) {
            return;
        }

        $application->setHeader('X-Content-Type-Options', 'nosniff', true);
        $application->setHeader('Referrer-Policy', 'strict-origin-when-cross-origin', true);

        if (!$this->debug) {
            $application->setHeader('Content-Security-Policy', $this->getPolicy(), true);
        }
    }

    /**
     * Get the Content-Security-Policy.
     *
     * There is no "frame-ancestors" on purpose: the help is shown in a frame by every Joomla site.
     *
     * @return  string
     */
    private function getPolicy(): string
    {
        $parts = parse_url($this->guideUrl);
        $guide = ($parts['scheme'] ?? 'https') . '://' . ($parts['host'] ?? 'guide.joomla.org')
            . (isset($parts['port']) ? ':' . $parts['port'] : '');

        $policy = [
            "default-src 'none'",
            // Only our own files: the test page, and the script with which Cloudflare shows e-mail addresses
            "script-src 'self'",
            "style-src 'self' $guide https://cdn.joomla.org",
            "font-src 'self' $guide https://cdn.joomla.org",
            "img-src 'self' data: $guide https://*.joomla.org",
            "frame-src 'self' $guide",
            "base-uri 'none'",
            "form-action 'none'",
        ];

        if ($this->reportUrl !== '') {
            $policy[] = 'report-uri ' . $this->reportUrl;
        }

        return implode('; ', $policy);
    }
}
