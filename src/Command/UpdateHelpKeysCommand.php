<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Command;

use Joomla\Console\Command\AbstractCommand;
use Joomla\Help\Guide\GuideClient;
use Joomla\Help\Guide\HelpKeyMatcher;
use Joomla\Help\Guide\HelpKeys;
use Joomla\Help\Guide\HelpKeyScanner;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Adds the help keys of new Joomla releases to the list, and checks the list against the guide
 */
class UpdateHelpKeysCommand extends AbstractCommand
{
    /**
     * The default command name
     *
     * @var  string|null
     */
    protected static $defaultName = 'help:update-keys';

    /**
     * Constructor.
     *
     * @param   HelpKeys        $keys     The known help keys.
     * @param   GuideClient     $guide    The guide.
     * @param   HelpKeyScanner  $scanner  The scanner.
     * @param   HelpKeyMatcher  $matcher  The matcher.
     */
    public function __construct(
        private readonly HelpKeys $keys,
        private readonly GuideClient $guide,
        private readonly HelpKeyScanner $scanner,
        private readonly HelpKeyMatcher $matcher
    ) {
        parent::__construct();
    }

    /**
     * Internal function to execute the command.
     *
     * @param   InputInterface   $input   The input to inject into the command.
     * @param   OutputInterface  $output  The output to inject into the command.
     *
     * @return  integer  The command exit code: 0 if the list is complete, 1 if somebody has to look at it
     */
    protected function doExecute(InputInterface $input, OutputInterface $output): int
    {
        $symfonyStyle = new SymfonyStyle($input, $output);
        $symfonyStyle->title('Update Help Keys');

        $paths    = $this->guide->getHelpPaths();
        $releases = [];
        $new      = [];
        $missing  = [];

        if ($paths === []) {
            $symfonyStyle->error('No help pages were found in the guide.');

            return 1;
        }

        foreach ((array) $input->getArgument('joomla') as $folder) {
            $folder     = rtrim(str_replace('\\', '/', $folder), '/');
            $version    = $this->scanner->getVersion($folder);
            $releases[] = $version;
            $found      = $this->scanner->scan($folder);

            $symfonyStyle->writeln(sprintf('Joomla %s: %d help keys', $version, \count($found)));

            foreach ($found as $key) {
                if ($this->keys->getPath($key) !== null || isset($new[$key])) {
                    continue;
                }

                $path = $this->matcher->match($key, $paths);

                if ($path === null) {
                    $missing[$key] = [$key, $version];
                } else {
                    $new[$key] = $path;
                }
            }
        }

        // Pages that have been renamed or removed; only the pages in the overview can be checked
        $gone = array_filter(
            $this->keys->all(),
            static fn (string $path): bool => str_starts_with($path, GuideClient::HELP_PATH . '/') && !\in_array($path, $paths, true)
        );

        if ($new !== []) {
            $symfonyStyle->section('New help keys');
            $symfonyStyle->table(['Help key', 'Page'], array_map(null, array_keys($new), $new));
        }

        if ($missing !== []) {
            $symfonyStyle->section('Help keys without a page: write the page or add the key to etc/help-keys.json by hand');
            $symfonyStyle->table(['Help key', 'Joomla'], array_values($missing));
        }

        if ($gone !== []) {
            $symfonyStyle->section('Pages that are not in the overview of the guide any more');
            $symfonyStyle->table(['Help key', 'Page'], array_map(null, array_keys($gone), $gone));
        }

        if (!$input->getOption('dry-run')) {
            $this->keys->add($new, $releases);
            $this->keys->save();
        }

        if ($missing !== [] || $gone !== []) {
            $symfonyStyle->warning('The list of help keys needs attention.');

            return 1;
        }

        $symfonyStyle->success(sprintf('The list is complete: %d new help keys.', \count($new)));

        return 0;
    }

    /**
     * Configures the current command.
     *
     * @return  void
     */
    protected function configure(): void
    {
        $this->setDescription('Add the help keys of new Joomla releases to etc/help-keys.json');
        $this->addArgument('joomla', InputArgument::IS_ARRAY, 'Folders with an unpacked Joomla release; none to check the list only');
        $this->addOption('dry-run', null, InputOption::VALUE_NONE, 'Show the changes without saving them');
    }
}
