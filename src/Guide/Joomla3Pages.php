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
 * The static help pages of Joomla 3. They are not revised any more.
 */
final class Joomla3Pages
{
    /**
     * The file for each help key, by the key in lower case.
     *
     * @var  array<string, string>
     */
    private readonly array $files;

    /**
     * The help keys as Joomla 3 writes them.
     *
     * @var  string[]
     */
    private readonly array $keys;

    /**
     * Constructor.
     *
     * @param   string  $list     Path to the JSON file with the help keys and their files.
     * @param   string  $baseUrl  The address of the folder with the pages.
     *
     * @throws  \RuntimeException
     */
    public function __construct(string $list, private readonly string $baseUrl)
    {
        $files = is_readable($list) ? json_decode((string) file_get_contents($list), true) : null;

        if (!\is_array($files) || $files === []) {
            throw new \RuntimeException('The list of Joomla 3 help pages is missing or invalid.');
        }

        $this->files = array_change_key_case($files);
        $this->keys  = array_keys($files);
    }

    /**
     * Get the address of a help page.
     *
     * @param   string  $key  The help key without the version prefix.
     *
     * @return  string|null  The address; null for an unknown key
     */
    public function getUrl(string $key): ?string
    {
        $file = $this->files[strtolower($key)] ?? null;

        return $file === null ? null : $this->getIndexUrl() . rawurlencode($file);
    }

    /**
     * Get all help keys.
     *
     * @return  string[]
     */
    public function getKeys(): array
    {
        return $this->keys;
    }

    /**
     * Get the address of the list of all pages.
     *
     * @return  string
     */
    public function getIndexUrl(): string
    {
        return rtrim($this->baseUrl, '/') . '/';
    }
}
