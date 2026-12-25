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
 * The list of help keys used by the CMS, with the path of the English page in the guide
 */
final class HelpKeys
{
    /**
     * The path of the English page for each help key.
     *
     * @var  array<string, string>
     */
    private array $keys;

    /**
     * The Joomla releases in which the keys were found.
     *
     * @var  string[]
     */
    private array $releases;

    /**
     * Constructor.
     *
     * @param   string  $file  Path to the JSON file.
     *
     * @throws  \RuntimeException
     */
    public function __construct(private readonly string $file)
    {
        $data = is_readable($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (!\is_array($data) || !\is_array($data['keys'] ?? null)) {
            throw new \RuntimeException('The list of help keys is missing or invalid.');
        }

        $this->keys     = $data['keys'];
        $this->releases = $data['releases'] ?? [];
    }

    /**
     * Get the path of the English page in the guide.
     *
     * @param   string  $key  The help key.
     *
     * @return  string|null  The path; null for an unknown key
     */
    public function getPath(string $key): ?string
    {
        return $this->keys[$key] ?? null;
    }

    /**
     * Get all help keys with their paths.
     *
     * @return  array<string, string>
     */
    public function all(): array
    {
        return $this->keys;
    }

    /**
     * Add help keys to the list. Keys are never removed, because sites with an older Joomla release still use them.
     *
     * @param   array<string, string>  $keys      The paths for the new keys.
     * @param   string[]               $releases  The Joomla releases that were scanned.
     *
     * @return  void
     */
    public function add(array $keys, array $releases): void
    {
        $this->keys     = array_merge($this->keys, $keys);
        $this->releases = array_values(array_unique(array_merge($this->releases, $releases)));

        ksort($this->keys, SORT_STRING);
        usort($this->releases, static fn (string $a, string $b): int => version_compare($a, $b));
    }

    /**
     * Save the list.
     *
     * @return  void
     *
     * @throws  \RuntimeException
     */
    public function save(): void
    {
        $json = json_encode(
            ['releases' => $this->releases, 'keys' => $this->keys],
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        if (file_put_contents($this->file, $json . "\n") === false) {
            throw new \RuntimeException('The list of help keys could not be saved.');
        }
    }
}
