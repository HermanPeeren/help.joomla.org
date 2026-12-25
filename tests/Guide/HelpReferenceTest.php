<?php

declare(strict_types=1);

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
    /**
     * @return  array<array<mixed>>
     */
    public static function references(): array
    {
        return [
            ['Help62:Articles', 'Articles', 6],
            ['Help40:Menu_Item:_Single_Article', 'Menu_Item:_Single_Article', 4],
            ['Help4.x:Articles', 'Articles', 4],
            ['Help4x:Articles', 'Articles', 4],
            ['help54:Articles: Edit', 'Articles:_Edit', 5],
            ['Help100:Articles', 'Articles', 10],
            ['Help30:Start_Here', 'Start_Here', 3],
            ['Help39:Start_Here', 'Start_Here', 3],
            ['Help310:Content_Article_Manager', 'Content_Article_Manager', 3],
            ['Help3.x:Start_Here', 'Start_Here', 3],
            ['Help3.10:Start_Here', 'Start_Here', 3],
            ['Help3x:Start_Here', 'Start_Here', 3],
            ['Help25:Content', 'Content', 2],
            ['Help15:Content', 'Content', 1],
            ['Main_Page', 'Main_Page', null],
            ['J3.x:Privacy', 'J3.x:Privacy', null],
            ['Help62:', 'Help62:', null],
            ['', '', null],
        ];
    }

    #[DataProvider('references')]
    public function testParse(string $keyref, string $key, ?int $major): void
    {
        $reference = HelpReference::parse($keyref);

        self::assertSame($key, $reference->key);
        self::assertSame($major, $reference->major);
    }
}
