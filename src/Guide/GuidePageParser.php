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
 * Reads a page of the guide: the article, its translations and the style sheets
 */
final class GuidePageParser
{
    /**
     * Hosts from which style sheets are used.
     */
    private const STYLESHEET_HOSTS = ['cdn.joomla.org'];

    /**
     * Elements which are kept, with their allowed attributes. Other elements are replaced by their content.
     */
    private const ELEMENTS = [
        'a'          => ['href', 'name'], 'abbr' => [], 'b' => [], 'big' => [], 'blockquote' => [], 'br' => [], 'caption' => [],
        'cite'       => [], 'code' => [], 'col' => ['span'], 'colgroup' => ['span'], 'dd' => [], 'del' => [], 'details' => ['open'],
        'dfn'        => [], 'div' => [], 'dl' => [], 'dt' => [], 'em' => [], 'figcaption' => [], 'figure' => [], 'h1' => [],
        'h2'         => [], 'h3' => [], 'h4' => [], 'h5' => [], 'h6' => [], 'hr' => [], 'i' => [],
        'img'        => ['src', 'alt', 'width', 'height', 'loading'], 'ins' => [], 'kbd' => [], 'li' => ['value'], 'mark' => [],
        'ol'         => ['start', 'type', 'reversed'], 'p' => [], 'pre' => [], 'q' => [], 's' => [], 'samp' => [], 'section' => [],
        'small'      => [], 'span' => [], 'strong' => [], 'sub' => [], 'summary' => [], 'sup' => [], 'table' => [], 'tbody' => [],
        'td'         => ['colspan', 'rowspan', 'headers'], 'tfoot' => [], 'th' => ['colspan', 'rowspan', 'scope', 'headers'],
        'thead'      => [], 'tr' => [], 'u' => [], 'ul' => [], 'var' => [], 'wbr' => [],
    ];

    /**
     * Attributes which are allowed on all elements, next to "aria-*".
     */
    private const ATTRIBUTES = ['class', 'dir', 'id', 'lang', 'role', 'title'];

    /**
     * Elements which are removed together with their content.
     */
    private const REMOVE = [
        'applet', 'audio', 'base', 'button', 'canvas', 'embed', 'form', 'frame', 'frameset', 'iframe', 'input', 'link', 'math',
        'meta', 'noscript', 'object', 'script', 'select', 'style', 'svg', 'template', 'textarea', 'title', 'video',
    ];

    /**
     * Constructor.
     *
     * @param   string  $baseUrl  The address of the guide, without a slash at the end.
     */
    public function __construct(private readonly string $baseUrl)
    {
    }

    /**
     * Parse a page.
     *
     * @param   string  $html  The HTML of the page.
     * @param   string  $url   The address of the page.
     *
     * @return  GuidePage
     *
     * @throws  \RuntimeException
     */
    public function parse(string $html, string $url): GuidePage
    {
        $document = new \DOMDocument();

        // The XML declaration tells libxml that the page is UTF-8
        $loaded = $html !== '' && $document->loadHTML(
            '<?xml encoding="UTF-8">' . $html,
            LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET | LIBXML_COMPACT
        );

        $xpath   = new \DOMXPath($document);
        $article = $loaded ? $this->first($xpath, '//*[contains(concat(" ", normalize-space(@class), " "), " com-content-article__body ")]') : null;

        if ($article === null) {
            throw new \RuntimeException('The page of the guide does not contain an article.');
        }

        $heading = $this->first($xpath, '//*[contains(concat(" ", normalize-space(@class), " "), " com-content-article ")]//h1')
            ?? $this->first($xpath, '//title');
        $root    = $document->documentElement;

        // Read everything else before the article is cleaned
        $translations = $this->getTranslations($xpath);
        $stylesheets  = $this->getStylesheets($xpath);
        $language     = $this->findLanguage($translations, (string) $root?->getAttribute('lang'));

        $this->clean($article);

        $content = '';

        foreach ($article->childNodes as $child) {
            $content .= $document->saveHTML($child);
        }

        return new GuidePage(
            $url,
            trim((string) preg_replace('/\s+/u', ' ', (string) $heading?->textContent)),
            trim($content),
            $language,
            strtolower((string) $root?->getAttribute('dir')) === 'rtl' ? 'rtl' : 'ltr',
            $translations,
            $stylesheets
        );
    }

    /**
     * Get the paths of all help pages from the overview page.
     *
     * @param   string  $html    The HTML of the overview.
     * @param   string  $prefix  The path under which the help pages are found.
     *
     * @return  string[]  The paths, without a slash at the start
     */
    public function parseIndex(string $html, string $prefix): array
    {
        preg_match_all('!href="/(' . preg_quote($prefix, '!') . '/[a-z0-9/_-]+)"!i', $html, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * Get the address of each translation. The guide lists them in the head of every page.
     *
     * @param   \DOMXPath  $xpath  The document.
     *
     * @return  array<string, string>
     */
    private function getTranslations(\DOMXPath $xpath): array
    {
        $translations = [];

        foreach ($xpath->query('//link[@hreflang][@rel="alternate"]') ?: [] as $link) {
            /** @var \DOMElement $link */
            $url = explode('?', $link->getAttribute('href'), 2)[0];
            $tag = $link->getAttribute('hreflang');

            if ($tag !== 'x-default' && str_starts_with($url, $this->baseUrl . '/')) {
                $translations[$tag] = $url;
            }
        }

        return $translations;
    }

    /**
     * Get the style sheets of the guide itself and of the Joomla CDN.
     *
     * @param   \DOMXPath  $xpath  The document.
     *
     * @return  string[]
     */
    private function getStylesheets(\DOMXPath $xpath): array
    {
        $stylesheets = [];
        $hosts       = [...self::STYLESHEET_HOSTS, parse_url($this->baseUrl, PHP_URL_HOST)];

        foreach ($xpath->query('//head//link[@rel="stylesheet"]') ?: [] as $link) {
            /** @var \DOMElement $link */
            $url = $this->absoluteUrl($link->getAttribute('href'));

            if ($url !== null && \in_array(parse_url($url, PHP_URL_HOST), $hosts, true)) {
                $stylesheets[] = $url;
            }
        }

        return $stylesheets;
    }

    /**
     * Get the language tag in the notation of the guide: the lang attribute contains "pt-br", the tag is "pt-BR".
     *
     * @param   array<string, string>  $translations  The translations.
     * @param   string                 $lang          The lang attribute.
     *
     * @return  string
     */
    private function findLanguage(array $translations, string $lang): string
    {
        foreach (array_keys($translations) as $tag) {
            if (strcasecmp($tag, $lang) === 0) {
                return $tag;
            }
        }

        return LanguageResolver::DEFAULT_LANGUAGE;
    }

    /**
     * Keep only the allowed elements and attributes, and make the addresses absolute.
     *
     * @param   \DOMNode  $parent  The node of which the children are cleaned.
     *
     * @return  void
     */
    private function clean(\DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof \DOMText && !$node instanceof \DOMCdataSection) {
                continue;
            }

            if (!$node instanceof \DOMElement || \in_array(strtolower($node->nodeName), self::REMOVE, true)) {
                $parent->removeChild($node);

                continue;
            }

            $this->clean($node);

            $name = strtolower($node->nodeName);

            if (!isset(self::ELEMENTS[$name])) {
                while ($node->firstChild !== null) {
                    $parent->insertBefore($node->firstChild, $node);
                }

                $parent->removeChild($node);

                continue;
            }

            $this->cleanAttributes($node, [...self::ATTRIBUTES, ...self::ELEMENTS[$name]]);
        }
    }

    /**
     * Clean the attributes of an element.
     *
     * @param   \DOMElement  $element  The element.
     * @param   string[]     $allowed  The allowed attributes.
     *
     * @return  void
     */
    private function cleanAttributes(\DOMElement $element, array $allowed): void
    {
        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->nodeName);

            if (!\in_array($name, $allowed, true) && !preg_match('/^aria-[a-z]+$/D', $name)) {
                $element->removeAttribute($attribute->nodeName);

                continue;
            }

            if ($name !== 'href' && $name !== 'src') {
                continue;
            }

            $url = $this->absoluteUrl($attribute->nodeValue ?? '');

            if ($url === null) {
                $element->removeAttribute($attribute->nodeName);

                continue;
            }

            $element->setAttribute($name, $url);

            // The help is shown in a small window or a frame, so links leave it. Links within the page stay.
            if ($name === 'href' && !str_starts_with($url, '#')) {
                $element->setAttribute('target', '_blank');
                $element->setAttribute('rel', 'noopener noreferrer');
            }
        }
    }

    /**
     * Make an address absolute.
     *
     * @param   string  $url  The address as found in the page.
     *
     * @return  string|null  The address; null if it can't be used
     */
    private function absoluteUrl(string $url): ?string
    {
        // Browsers ignore control characters and spaces around an address
        $url = trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', $url));

        if ($url === '') {
            return null;
        }

        if ($url[0] === '#' || preg_match('!^(https?://|mailto:)!i', $url)) {
            return $url;
        }

        if (str_starts_with($url, '//')) {
            return 'https:' . $url;
        }

        // Any other scheme, like "javascript:"
        if (preg_match('!^[^/?#]*:!', $url)) {
            return null;
        }

        return $this->baseUrl . '/' . ltrim($url, '/');
    }

    /**
     * Get the first element for an XPath expression.
     *
     * @param   \DOMXPath  $xpath       The document.
     * @param   string     $expression  The expression.
     *
     * @return  \DOMElement|null
     */
    private function first(\DOMXPath $xpath, string $expression): ?\DOMElement
    {
        $nodes = $xpath->query($expression);
        $node  = $nodes ? $nodes->item(0) : null;

        return $node instanceof \DOMElement ? $node : null;
    }
}
