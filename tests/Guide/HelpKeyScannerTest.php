<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Tests\Guide;

use Joomla\Help\Guide\HelpKeyMatcher;
use Joomla\Help\Guide\HelpKeys;
use Joomla\Help\Guide\HelpKeyScanner;
use PHPUnit\Framework\TestCase;

final class HelpKeyScannerTest extends TestCase
{
    private string $folder;

    protected function setUp(): void
    {
        $this->folder = str_replace('\\', '/', sys_get_temp_dir()) . '/help-' . bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->folder)) {
            return;
        }

        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->folder, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->folder);
    }

    private function write(string $path, string $content): void
    {
        $file = $this->folder . '/' . $path;

        if (!is_dir(\dirname($file))) {
            mkdir(\dirname($file), 0777, true);
        }

        file_put_contents($file, $content);
    }

    public function testScan(): void
    {
        $this->write('administrator/a.php', "ToolbarHelper::help('Articles');\n\$toolbar->help(\n    'Banners:_Edit', true);\n\$t->help(\$ref);");
        $this->write('administrator/b.php', "ToolbarHelper::help('JHELP_OLD');");
        $this->write('administrator/language/en-GB/en-GB.ini', 'JHELP_OLD="Old_Key"' . "\n" . 'JHELP_UNUSED="Unused"');
        $this->write('modules/m.xml', "<x>\n<help\n  url=\"\" key=\"Site_Modules:_Who%27s_Online\" />\n<help key=\"\"/></x>");
        $this->write('administrator/help/en-GB/toc.json', '{"Glossary":"GLOSSARY"}');
        $this->write('tests/t.php', "x::help('Test')");
        $this->write('libraries/src/Version.php', 'const MAJOR_VERSION = 6; public const MINOR_VERSION = 2; const PATCH_VERSION = 1;');

        $scanner = new HelpKeyScanner();

        self::assertSame(
            ['Articles', 'Banners:_Edit', 'Glossary', 'Old_Key', "Site_Modules:_Who's_Online"],
            $scanner->scan($this->folder)
        );
        self::assertSame('6.2', $scanner->getVersion($this->folder));
    }

    public function testMatch(): void
    {
        $matcher = new HelpKeyMatcher();
        $paths   = ['h/articles/articles', 'h/articles/articles-edit', 'h/menu-items/tags/list', 'h/x/list', 'h/a/double', 'h/b/double'];

        self::assertSame('h/articles/articles', $matcher->match('Articles', $paths));
        self::assertSame('h/articles/articles-edit', $matcher->match('Articles:_New_or_Edit', $paths));
        self::assertSame('h/menu-items/tags/list', $matcher->match('Menu_Item:_List', $paths));
        self::assertNull($matcher->match('Double', $paths));
        self::assertNull($matcher->match('Unknown:_Key', $paths));
    }

    public function testKeysAreAddedAndNeverRemoved(): void
    {
        $this->write('keys.json', '{"releases":["6.2"],"keys":{"B":"b"}}');

        $keys = new HelpKeys($this->folder . '/keys.json');
        $keys->add(['A' => 'a'], ['6.10', '6.3', '6.2']);
        $keys->save();

        $saved = json_decode((string) file_get_contents($this->folder . '/keys.json'), true);

        self::assertSame(['releases' => ['6.2', '6.3', '6.10'], 'keys' => ['A' => 'a', 'B' => 'b']], $saved);
        self::assertSame('b', (new HelpKeys($this->folder . '/keys.json'))->getPath('B'));
        self::assertNull($keys->getPath('C'));
    }
}
