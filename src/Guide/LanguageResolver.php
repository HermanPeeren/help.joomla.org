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
 * Chooses the language of a help page from the languages in which that page is available
 *
 * There is no list of languages here: the available languages are read from the guide.
 */
final class LanguageResolver
{
    /**
     * The language of the CMS comes first, the browser only decides which regional variant is used.
     */
    public const SOURCE_CMS = 'cms';

    /**
     * The languages of the browser come first.
     */
    public const SOURCE_BROWSER = 'browser';

    /**
     * The language that is used if nothing else is available.
     */
    public const DEFAULT_LANGUAGE = 'en-GB';

    /**
     * Constructor.
     *
     * @param   string                 $source     One of the SOURCE_* constants.
     * @param   array<string, string>  $fallbacks  Fallbacks that differ from the main variant, e.g. ["gl-ES" => "es-ES"].
     */
    public function __construct(
        private readonly string $source = self::SOURCE_CMS,
        private array $fallbacks = []
    ) {
        $this->fallbacks = array_change_key_case($fallbacks);
    }

    /**
     * Choose the language.
     *
     * @param   string    $cmsLanguage     The language sent by the CMS: "pt", or a full tag like "pt-BR".
     * @param   string    $acceptLanguage  The Accept-Language header of the browser.
     * @param   string[]  $available       The language tags in which the page is available.
     *
     * @return  string  One of the available languages, or the default language
     */
    public function resolve(string $cmsLanguage, string $acceptLanguage, array $available): string
    {
        $cmsLanguage = $this->isTag($cmsLanguage) ? $cmsLanguage : self::DEFAULT_LANGUAGE;
        $browser     = $this->parseAcceptLanguage($acceptLanguage);

        if ($this->source === self::SOURCE_BROWSER) {
            $wanted = [...$browser, $cmsLanguage];
        } else {
            $sameLanguage = array_filter($browser, fn (string $tag): bool => $this->primary($tag) === $this->primary($cmsLanguage));

            // A full tag is precise enough, "pt" needs the browser to tell which variant it is
            $wanted = str_contains($cmsLanguage, '-') ? [$cmsLanguage] : [...$sameLanguage, $cmsLanguage];
        }

        foreach ($wanted as $tag) {
            $match = $this->match($tag, $available);

            if ($match !== null) {
                return $match;
            }
        }

        return self::DEFAULT_LANGUAGE;
    }

    /**
     * Find the best available language for one tag: the language itself, its fallbacks, the main variant, any variant.
     *
     * @param   string    $tag        The language tag.
     * @param   string[]  $available  The available language tags.
     *
     * @return  string|null
     */
    private function match(string $tag, array $available): ?string
    {
        $byTag = [];

        foreach ($available as $language) {
            $byTag[strtolower($language)] = $language;
        }

        $tag  = strtolower($tag);
        $next = $tag;
        $seen = [];

        while ($next !== null && !isset($seen[$next])) {
            if (isset($byTag[$next])) {
                return $byTag[$next];
            }

            $seen[$next] = true;
            $next        = isset($this->fallbacks[$next]) ? strtolower($this->fallbacks[$next]) : null;
        }

        // The main variant has the same language and region: de-DE, fr-FR, pt-PT
        $primary = $this->primary($tag);

        if (isset($byTag[$primary . '-' . $primary])) {
            return $byTag[$primary . '-' . $primary];
        }

        foreach ($byTag as $lower => $language) {
            if ($this->primary($lower) === $primary) {
                return $language;
            }
        }

        return null;
    }

    /**
     * Parse an Accept-Language header.
     *
     * @param   string  $header  The header.
     *
     * @return  string[]  The language tags, the preferred one first
     */
    private function parseAcceptLanguage(string $header): array
    {
        $quality = [];

        foreach (\array_slice(explode(',', $header), 0, 20) as $part) {
            [$tag, $parameter] = array_map('trim', explode(';', $part, 2)) + [1 => ''];

            if (!$this->isTag($tag) || isset($quality[$tag])) {
                continue;
            }

            $value = preg_match('/^q\s*=\s*([01](?:\.\d{0,3})?)$/i', $parameter, $matches) ? (float) $matches[1] : 1.0;

            if ($value > 0) {
                $quality[$tag] = $value;
            }
        }

        arsort($quality);

        return array_map('strval', array_keys($quality));
    }

    /**
     * Get the language of a tag without the region.
     *
     * @param   string  $tag  The language tag.
     *
     * @return  string
     */
    private function primary(string $tag): string
    {
        return strtolower(explode('-', $tag, 2)[0]);
    }

    /**
     * Is this a well-formed language tag?
     *
     * @param   string  $tag  The language tag.
     *
     * @return  bool
     */
    private function isTag(string $tag): bool
    {
        return preg_match('/^[a-z]{2,3}(-[a-z0-9]{2,8}){0,3}$/iD', $tag) === 1;
    }
}
