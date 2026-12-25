<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Guide;

/**
 * A key reference as sent by the CMS, e.g. "Help62:Articles:_Edit"
 */
final class HelpReference
{
    /**
     * Constructor.
     *
     * @param   string    $key    The help key without the version prefix.
     * @param   int|null  $major  The major version of Joomla; null for a reference without a version.
     */
    private function __construct(
        public readonly string $key,
        public readonly ?int $major
    ) {
    }

    /**
     * Parse a key reference.
     *
     * @param   string  $keyref  The key reference.
     *
     * @return  self
     */
    public static function parse(string $keyref): self
    {
        $keyref = str_replace(' ', '_', trim($keyref));

        if (!preg_match('/^Help(\d+)(x|\.[0-9x]+)?:_*(.+)$/is', $keyref, $matches)) {
            return new self($keyref, null);
        }

        return new self($matches[3], self::getMajorVersion($matches[1], $matches[2] !== ''));
    }

    /**
     * Get the major version.
     *
     * The CMS sends the major and minor version without a separator: 39 is 3.9, 310 is 3.10, 62 is 6.2 and 100 is 10.0.
     *
     * @param   string  $digits        The digits after "Help".
     * @param   bool    $hasSeparator  Are the digits followed by a separate minor version, as in "Help4.x"?
     *
     * @return  int
     */
    private static function getMajorVersion(string $digits, bool $hasSeparator): int
    {
        if ($hasSeparator || \strlen($digits) === 1) {
            return (int) $digits;
        }

        return $digits === '310' ? 3 : (int) substr($digits, 0, -1);
    }
}
