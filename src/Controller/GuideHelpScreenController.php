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
use Joomla\Help\Guide\Joomla3Pages;
use Joomla\Help\Guide\LanguageResolver;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use Twig\Environment;

/**
 * Shows the help pages of Joomla 4 and later from the guide and redirects to the static help pages of Joomla 3.
 * Everything else is left to the wiki controller.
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
     * @param   Joomla3Pages|null     $joomla3         The static help pages of Joomla 3; null to take these from the wiki.
     */
    public function __construct(
        private readonly HelpScreenController $wikiController,
        private readonly HelpKeys $keys,
        private readonly GuideClient $guide,
        private readonly LanguageResolver $languages,
        private readonly Environment $twig,
        private readonly bool $enabled,
        private readonly ?Joomla3Pages $joomla3 = null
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

        if (!\is_string($keyref) || !\is_string($lang)) {
            return $this->wikiController->execute();
        }

        // The language can also be the last part of the key reference
        if (preg_match('!^(.+)/([a-z]{2,3}(?:-[a-z0-9]+)*)$!iD', $keyref, $matches)) {
            [, $keyref, $lang] = $matches;
        }

        $reference = HelpReference::parse($keyref);

        if ($reference->isJoomla3 && $this->joomla3 !== null) {
            $this->redirectToJoomla3Page($this->joomla3, $reference->key);

            return true;
        }

        if (!$this->enabled || !$reference->isGuide) {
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
     * Redirect to a static help page of Joomla 3. These pages are in English only.
     *
     * @param   Joomla3Pages  $pages  The static help pages.
     * @param   string        $key    The help key.
     *
     * @return  void
     */
    private function redirectToJoomla3Page(Joomla3Pages $pages, string $key): void
    {
        $url = $pages->getUrl($key);

        if ($url === null) {
            $this->respond('helpscreen/guide-missing.html.twig', ['overview' => $pages->getIndexUrl()], 404);

            return;
        }

        $application = $this->getApplication();

        $application->allowCache(true);

        // Not permanently: the pages can move, and browsers never forget a permanent redirect
        $application->setResponse(new RedirectResponse($url, 302, ['Cache-Control' => 'public, max-age=900']));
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
