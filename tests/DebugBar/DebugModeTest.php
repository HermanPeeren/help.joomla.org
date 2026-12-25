<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests\DebugBar;

use Joomla\Help\DebugBar\DebugMode;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DebugModeTest extends TestCase
{
    /**
     * @return  array<string, array{bool, array<string, string>, bool}>
     */
    public static function requests(): array
    {
        return [
            'this computer'                 => [true, ['REMOTE_ADDR' => '127.0.0.1'], true],
            'this computer, IPv6'           => [true, ['REMOTE_ADDR' => '::1'], true],
            'switched off'                  => [false, ['REMOTE_ADDR' => '127.0.0.1'], false],
            'another computer'              => [true, ['REMOTE_ADDR' => '203.0.113.5'], false],
            'forged host name'              => [true, ['REMOTE_ADDR' => '203.0.113.5', 'HTTP_HOST' => 'localhost'], false],
            'through a proxy on the server' => [true, ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '127.0.0.1'], false],
            'through Cloudflare'            => [true, ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_CF_CONNECTING_IP' => '203.0.113.5'], false],
            'no address'                    => [true, [], false],
        ];
    }

    /**
     * @param  array<string, string>  $server
     */
    #[DataProvider('requests')]
    public function testIsAllowed(bool $enabled, array $server, bool $expected): void
    {
        self::assertSame($expected, DebugMode::isAllowed($enabled, $server));
    }
}
