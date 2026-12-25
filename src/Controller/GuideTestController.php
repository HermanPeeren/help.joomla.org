<?php

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Controller;

use Joomla\Controller\AbstractController;
use Joomla\Help\Guide\HelpKeys;
use Joomla\Help\Guide\Joomla3Pages;
use Joomla\Router\Exception\RouteNotFoundException;
use Laminas\Diactoros\Response\HtmlResponse;
use Twig\Environment;

/**
 * Shows a page to try all help keys and languages. Only available if "guide.test_page" is set in the configuration.
 *
 * @method  \Joomla\Help\WebApplication  getApplication()
 */
class GuideTestController extends AbstractController
{
    /**
     * Constructor.
     *
     * @param   HelpKeys           $keys     The known help keys.
     * @param   Environment        $twig     The Twig environment.
     * @param   bool               $enabled  Is the test page available?
     * @param   Joomla3Pages|null  $joomla3  The static help pages of Joomla 3; null when these are not used.
     */
    public function __construct(
        private readonly HelpKeys $keys,
        private readonly Environment $twig,
        private readonly bool $enabled,
        private readonly ?Joomla3Pages $joomla3 = null
    ) {
    }

    /**
     * Execute the controller.
     *
     * @return  boolean
     *
     * @throws  RouteNotFoundException
     */
    public function execute(): bool
    {
        if (!$this->enabled) {
            throw new RouteNotFoundException('Unable to handle request for route `test`.', 404);
        }

        $this->getApplication()->setResponse(
            new HtmlResponse(
                $this->twig->render(
                    'helpscreen/guide-test.html.twig',
                    ['keys' => array_keys($this->keys->all()), 'joomla3Keys' => $this->joomla3?->getKeys() ?? []]
                )
            )
        );

        return true;
    }
}
