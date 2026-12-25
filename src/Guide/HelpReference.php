<?php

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
     * @param   string  $key        The help key without the version prefix.
     * @param   bool    $isGuide    Is this a help key of Joomla 4 or later?
     * @param   bool    $isJoomla3  Is this a help key of Joomla 3?
     */
    private function __construct(
        public readonly string $key,
        public readonly bool $isGuide,
        public readonly bool $isJoomla3 = false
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

        // Joomla 3 has two notations of its own: "Help3x" and "Help310"
        if (preg_match('/^Help3(?:\d|10|x|\.[0-9x]+)?:_*(.+)$/is', $keyref, $matches)) {
            return new self($matches[1], false, true);
        }

        if (!preg_match('/^Help(\d+)(\.[0-9x]+)?:_*(.+)$/is', $keyref, $matches)) {
            return new self($keyref, false);
        }

        return new self($matches[3], self::isGuideVersion($matches[1], $matches[2] !== ''));
    }

    /**
     * Is this the version of a Joomla release which has its help pages in the guide (4.0 and later)?
     *
     * The CMS sends the major and minor version without a separator: 39 is 3.9, 310 is 3.10, 62 is 6.2 and 100 is 10.0.
     *
     * @param   string  $digits        The digits after "Help".
     * @param   bool    $hasSeparator  Are the digits followed by a separate minor version, as in "Help4.x"?
     *
     * @return  bool
     */
    private static function isGuideVersion(string $digits, bool $hasSeparator): bool
    {
        if ($hasSeparator || \strlen($digits) === 1) {
            return (int) $digits >= 4;
        }

        return \strlen($digits) > 2 || (int) $digits >= 40;
    }
}
