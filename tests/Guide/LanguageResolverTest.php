<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests\Guide;

use Joomla\Help\Guide\LanguageResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LanguageResolverTest extends TestCase
{
    private const AVAILABLE = ['cs-CZ', 'de-DE', 'en-GB', 'es-ES', 'fr-FR', 'nl-NL', 'pt-BR', 'pt-PT'];

    /**
     * @return  array<array<mixed>>
     */
    public static function cmsLanguages(): array
    {
        return [
            'browser chooses the variant'          => ['pt', 'pt-BR,pt;q=0.9,en;q=0.8', 'pt-BR'],
            'browser with the main variant'        => ['pt', 'pt-PT,pt;q=0.9', 'pt-PT'],
            'main variant without a browser'       => ['pt', '', 'pt-PT'],
            'other browser language is ignored'    => ['de', 'en-US,en;q=0.9', 'de-DE'],
            'variant falls back on main variant'   => ['de', 'de-AT,de;q=0.9', 'de-DE'],
            'full tag from the CMS wins'           => ['pt-BR', 'pt-PT', 'pt-BR'],
            'full tag falls back on main variant'  => ['fr-CA', '', 'fr-FR'],
            'main variant with another name'       => ['cs', '', 'cs-CZ'],
            'English for a language without pages' => ['sv', 'sv-SE,de;q=0.5', 'en-GB'],
            'English'                              => ['en', 'nl', 'en-GB'],
            'no language'                          => ['', '', 'en-GB'],
            'nonsense'                             => ['../../etc', '../x;q=9,,;', 'en-GB'],
        ];
    }

    #[DataProvider('cmsLanguages')]
    public function testCmsLanguageFirst(string $cms, string $browser, string $expected): void
    {
        self::assertSame($expected, (new LanguageResolver())->resolve($cms, $browser, self::AVAILABLE));
    }

    /**
     * @return  array<array<mixed>>
     */
    public static function browserLanguages(): array
    {
        return [
            'browser before the CMS'         => ['de', 'nl,en;q=0.8', 'nl-NL'],
            'order by quality'               => ['en', 'fr;q=0.5,de-CH;q=0.9', 'de-DE'],
            'next browser language'          => ['en', 'sv,es;q=0.5', 'es-ES'],
            'CMS if the browser has nothing' => ['de', '', 'de-DE'],
            'excluded language'              => ['en', 'nl;q=0', 'en-GB'],
        ];
    }

    #[DataProvider('browserLanguages')]
    public function testBrowserLanguageFirst(string $cms, string $browser, string $expected): void
    {
        $resolver = new LanguageResolver(LanguageResolver::SOURCE_BROWSER);

        self::assertSame($expected, $resolver->resolve($cms, $browser, self::AVAILABLE));
    }

    public function testConfiguredFallbacks(): void
    {
        $resolver = new LanguageResolver('cms', ['gl-ES' => 'es-ES', 'pt' => 'pt-BR', 'xx' => 'yy', 'yy' => 'xx']);

        self::assertSame('es-ES', $resolver->resolve('gl-ES', '', self::AVAILABLE));
        self::assertSame('pt-BR', $resolver->resolve('pt', '', self::AVAILABLE));
        self::assertSame('en-GB', $resolver->resolve('xx', '', self::AVAILABLE));
    }

    public function testNewLanguageNeedsNoChange(): void
    {
        self::assertSame('sv-SE', (new LanguageResolver())->resolve('sv', '', [...self::AVAILABLE, 'sv-SE']));
    }
}
