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
 * Finds the page of the guide for a new help key by comparing it with the paths of the pages
 */
final class HelpKeyMatcher
{
    /**
     * Find the page for a help key.
     *
     * @param   string    $key    The help key, e.g. "Menu_Item:_Single_Article".
     * @param   string[]  $paths  The paths of all help pages.
     *
     * @return  string|null  The path; null if there is no page or more than one
     */
    public function match(string $key, array $paths): ?string
    {
        // Compare from strict to loose: the whole key, "New or Edit" as "Edit", and the last part within its section
        $variants = array_unique([$key, str_ireplace('New_or_Edit', 'Edit', $key)]);

        foreach ($variants as $variant) {
            $name  = $this->normalise($variant);
            $match = $this->unique($paths, fn (string $path): bool => $this->normalise(basename($path)) === $name);

            if ($match !== null) {
                return $match;
            }
        }

        if (!str_contains($key, ':')) {
            return null;
        }

        [$section, $name] = array_map($this->normalise(...), explode(':', $key, 2));

        return $this->unique(
            $paths,
            fn (string $path): bool => $this->normalise(basename($path)) === $name
                && str_contains($this->normalise(\dirname($path)), $section)
        );
    }

    /**
     * Get the only path that meets a condition.
     *
     * @param   string[]                $paths      The paths.
     * @param   callable(string): bool  $condition  The condition.
     *
     * @return  string|null
     */
    private function unique(array $paths, callable $condition): ?string
    {
        $found = array_values(array_filter($paths, $condition));

        return \count($found) === 1 ? $found[0] : null;
    }

    /**
     * Reduce a text to its letters and digits.
     *
     * @param   string  $text  The text.
     *
     * @return  string
     */
    private function normalise(string $text): string
    {
        return (string) preg_replace('/[^a-z0-9]/', '', strtolower($text));
    }
}
