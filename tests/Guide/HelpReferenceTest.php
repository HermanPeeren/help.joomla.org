<?php

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests\Guide;

use Joomla\Help\Guide\HelpReference;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HelpReferenceTest extends TestCase
{
    public static function references(): array
    {
        return [
            ['Help62:Articles', 'Articles', true],
            ['Help40:Menu_Item:_Single_Article', 'Menu_Item:_Single_Article', true],
            ['Help4.x:Articles', 'Articles', true],
            ['help54:Articles: Edit', 'Articles:_Edit', true],
            ['Help100:Articles', 'Articles', true],
            ['Help3.x:Articles', 'Articles', false],
            ['Help39:Articles', 'Articles', false],
            ['Help310:Content_Article_Manager', 'Content_Article_Manager', false],
            ['Help25:Content', 'Content', false],
            ['Help15:Content', 'Content', false],
            ['Main_Page', 'Main_Page', false],
            ['Help62:', 'Help62:', false],
            ['', '', false],
        ];
    }

    #[DataProvider('references')]
    public function testParse(string $keyref, string $key, bool $isGuide): void
    {
        $reference = HelpReference::parse($keyref);

        self::assertSame($key, $reference->key);
        self::assertSame($isGuide, $reference->isGuide);
    }
}
