<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\DebugBar;

use DebugBar\StandardDebugBar;

/**
 * Decides whether the debug bar can be shown. It contains the configuration and details of the server, so it is only
 * meant for a developer who works on this computer.
 */
final class DebugMode
{
    /**
     * Headers which show that the request came through a proxy, so that the visitor can be someone else.
     */
    private const PROXY_HEADERS = ['HTTP_FORWARDED', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'HTTP_CF_CONNECTING_IP', 'HTTP_VIA'];

    /**
     * Can the debug bar be shown for this request?
     *
     * @param   bool                  $enabled  Is debug mode switched on in the configuration?
     * @param   array<string, mixed>  $server   The server variables.
     *
     * @return  bool
     */
    public static function isAllowed(bool $enabled, array $server): bool
    {
        return $enabled
            && \in_array($server['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)
            && array_intersect_key($server, array_flip(self::PROXY_HEADERS)) === []
            // A development package, which is not installed on the live site
            && class_exists(StandardDebugBar::class);
    }
}
