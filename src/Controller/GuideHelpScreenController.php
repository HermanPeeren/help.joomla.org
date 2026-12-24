<?php

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Controller;

use Joomla\Controller\AbstractController;
use Joomla\Help\Guide\GuideClient;
use Joomla\Help\Guide\HelpKeys;
use Joomla\Help\Guide\HelpReference;
use Joomla\Help\Guide\LanguageResolver;
use Laminas\Diactoros\Response\HtmlResponse;
use Twig\Environment;

/**
 * Shows the help pages of Joomla 4 and later from the guide. Everything else is left to the wiki controller.
 *
 * @method  \Joomla\Help\WebApplication  getApplication()
 */
class GuideHelpScreenController extends AbstractController
{
    /**
     * Constructor.
     *
     * @param   HelpScreenController  $wikiController  The controller for the help pages of the wiki.
     * @param   HelpKeys              $keys            The known help keys.
     * @param   GuideClient           $guide           The guide.
     * @param   LanguageResolver      $languages       The language resolver.
     * @param   Environment           $twig            The Twig environment.
     * @param   bool                  $enabled         Are the help pages of Joomla 4 and later taken from the guide?
     */
    public function __construct(
        private readonly HelpScreenController $wikiController,
        private readonly HelpKeys $keys,
        private readonly GuideClient $guide,
        private readonly LanguageResolver $languages,
        private readonly Environment $twig,
        private readonly bool $enabled
    ) {
    }

    /**
     * Execute the controller.
     *
     * @return  boolean
     */
    public function execute(): bool
    {
        $input  = $this->getInput();
        $keyref = $input->get('keyref', '', 'raw');
        $lang   = $input->get('lang', '', 'raw');

        if (!$this->enabled || !\is_string($keyref) || !\is_string($lang)) {
            return $this->wikiController->execute();
        }

        // The language can also be the last part of the key reference
        if (preg_match('!^(.+)/([a-z]{2,3}(?:-[a-z0-9]+)*)$!iD', $keyref, $matches)) {
            [, $keyref, $lang] = $matches;
        }

        $reference = HelpReference::parse($keyref);

        if (!$reference->isGuide) {
            return $this->wikiController->execute();
        }

        $path = $this->keys->getPath($reference->key);

        if ($path === null) {
            $this->respond('helpscreen/guide-missing.html.twig', [], 404);

            return true;
        }

        $page     = $this->guide->getPage($path);
        $language = $this->languages->resolve(
            $lang,
            $input->server->getString('HTTP_ACCEPT_LANGUAGE', ''),
            array_keys($page->translations)
        );

        $this->respond('helpscreen/guide.html.twig', ['page' => $this->guide->getTranslation($page, $language)]);

        return true;
    }

    /**
     * Set the response.
     *
     * @param   string                $template  The template.
     * @param   array<string, mixed>  $data      The data for the template.
     * @param   int                   $status    The HTTP status.
     *
     * @return  void
     */
    private function respond(string $template, array $data, int $status = 200): void
    {
        $application = $this->getApplication();

        $application->allowCache(true);

        $response = new HtmlResponse(
            $this->twig->render($template, $data),
            $status,
            [
                // The language depends on the browser, so only the browser itself can keep the page
                'Cache-Control' => 'private, max-age=900',
                'Vary'          => 'Accept-Language',
            ]
        );

        $application->setResponse($response);
    }
}
