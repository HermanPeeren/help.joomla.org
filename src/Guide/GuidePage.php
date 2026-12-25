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
 * A page of the guide
 */
final class GuidePage
{
    /**
     * Constructor.
     *
     * @param   string                 $url           The address of the page in the guide.
     * @param   string                 $title         The title as plain text.
     * @param   string                 $content       The cleaned HTML of the article.
     * @param   string                 $language      The language tag of the page.
     * @param   string                 $direction     The text direction: "ltr" or "rtl".
     * @param   array<string, string>  $translations  The addresses of all translations by language tag, including this page.
     * @param   string[]               $stylesheets   The addresses of the style sheets of the guide.
     */
    public function __construct(
        public readonly string $url,
        public readonly string $title,
        public readonly string $content,
        public readonly string $language,
        public readonly string $direction,
        public readonly array $translations,
        public readonly array $stylesheets
    ) {
    }
}
