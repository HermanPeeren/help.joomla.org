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
 * Finds the help keys that are used in the files of a Joomla release
 */
final class HelpKeyScanner
{
    /**
     * Folders without help keys of the CMS itself.
     */
    private const SKIP = ['.git', 'cache', 'images', 'installation', 'libraries/vendor', 'media', 'node_modules', 'tests', 'tmp'];

    /**
     * Find the help keys.
     *
     * @param   string  $root  The folder with the unpacked release.
     *
     * @return  string[]  The help keys, sorted
     *
     * @throws  \RuntimeException
     */
    public function scan(string $root): array
    {
        $keys    = [];
        $strings = [];

        foreach ($this->getFiles($root) as $file) {
            $content = (string) file_get_contents($file->getPathname());

            switch (strtolower($file->getExtension())) {
                case 'php':
                    // ToolbarHelper::help('Articles') and $toolbar->help('Articles')
                    preg_match_all('/(?:::|->)help\(\s*([\'"])([^\'"$]+)\1/', $content, $matches);
                    array_push($keys, ...$matches[2]);

                    preg_match_all('/[\'"](JHELP_[A-Z0-9_]+)[\'"]/', $content, $matches);
                    array_push($keys, ...$matches[1]);

                    break;

                case 'xml':
                    // <help key="Menu_Item:_Single_Article"/>
                    preg_match_all('/<help\b[^>]*?\skey\s*=\s*"([^"]+)"/', $content, $matches);
                    array_push($keys, ...$matches[1]);

                    break;

                case 'ini':
                    preg_match_all('/^\s*(JHELP_[A-Z0-9_]+)\s*=\s*"([^"]*)"/m', $content, $matches);
                    $strings = array_merge($strings, array_combine($matches[1], $matches[2]));

                    break;

                case 'json':
                    // The table of contents of System > Help
                    $toc = json_decode($content, true);

                    if (\is_array($toc)) {
                        array_push($keys, ...array_map('strval', array_keys($toc)));
                    }

                    break;
            }
        }

        // Older releases have the key in a language string. The CMS sends the key as part of an address, so decode it.
        $keys = array_map(static fn (string $key): string => rawurldecode($strings[$key] ?? $key), $keys);
        $keys = array_unique(array_filter($keys, static fn (string $key): bool => $key !== '' && !str_starts_with($key, 'JHELP_')));

        sort($keys, SORT_STRING);

        return $keys;
    }

    /**
     * Get the minor version of the release, e.g. "6.2". Patch releases don't bring new help pages.
     *
     * @param   string  $root  The folder with the unpacked release.
     *
     * @return  string
     *
     * @throws  \RuntimeException
     */
    public function getVersion(string $root): string
    {
        $file    = $root . '/libraries/src/Version.php';
        $content = is_file($file) ? (string) file_get_contents($file) : '';
        $version = [];

        foreach (['MAJOR', 'MINOR'] as $part) {
            if (!preg_match('/const\s+(?:int\s+)?' . $part . '_VERSION\s*=\s*(\d+)/', $content, $matches)) {
                throw new \RuntimeException(sprintf('"%s" does not contain Joomla.', $root));
            }

            $version[] = $matches[1];
        }

        return implode('.', $version);
    }

    /**
     * Get the files that can contain help keys.
     *
     * @param   string  $root  The folder with the unpacked release.
     *
     * @return  iterable<\SplFileInfo>
     */
    private function getFiles(string $root): iterable
    {
        $directory = new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS);
        $filter    = new \RecursiveCallbackFilterIterator(
            $directory,
            static function (\SplFileInfo $file) use ($root): bool {
                $path = str_replace('\\', '/', substr($file->getPathname(), \strlen($root) + 1));

                if ($file->isDir()) {
                    return !\in_array($path, self::SKIP, true);
                }

                // Other languages have the same keys
                return match (strtolower($file->getExtension())) {
                    'php', 'xml' => true,
                    'ini'        => str_contains($path, 'en-GB'),
                    'json'       => str_ends_with($path, 'help/en-GB/toc.json'),
                    default      => false,
                };
            }
        );

        return new \RecursiveIteratorIterator($filter);
    }
}
