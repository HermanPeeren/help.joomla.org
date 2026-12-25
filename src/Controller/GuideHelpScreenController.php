<?php

declare(strict_types=1);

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
use Joomla\Input\Input;
use Laminas\Diactoros\Response\HtmlResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use Twig\Environment;

/**
 * Shows the help pages of Joomla 4 and later from the guide and redirects to the static help pages of Joomla 3.
 *
 * @method  \Joomla\Help\WebApplication  getApplication()
 */
class GuideHelpScreenController extends AbstractController
{
    /**
     * Constructor.
     *
     * @param   HelpKeys          $keys       The known help keys of Joomla 4 and later.
     * @param   GuideClient       $guide      The guide.
     * @param   LanguageResolver  $languages  The language resolver.
     * @param   Joomla3Pages      $joomla3    The static help pages of Joomla 3.
     * @param   Environment       $twig       The Twig environment.
     */
    public function __construct(
        private readonly HelpKeys $keys,
        private readonly GuideClient $guide,
        private readonly LanguageResolver $languages,
        private readonly Joomla3Pages $joomla3,
        private readonly Environment $twig
    ) {
    }

    /**
     * Execute the controller.
     *
     * @return  boolean
     */
    public function execute(): bool
    {
        $input  = $this->getInput() ?? new Input([]);
        $keyref = $input->get('keyref', '', 'raw');
        $lang   = $input->get('lang', '', 'raw');

        if (!\is_string($keyref) || !\is_string($lang)) {
            $this->respondNotFound();

            return true;
        }

        // The language can also be the last part of the key reference
        if (preg_match('!^(.+)/([a-z]{2,3}(?:-[a-z0-9]+)*)$!iD', $keyref, $matches)) {
            [, $keyref, $lang] = $matches;
        }

        $reference = HelpReference::parse($keyref);

        if ($reference->major === 3) {
            $this->redirectToJoomla3Page($reference->key);

            return true;
        }

        if ($reference->major !== null && $reference->major < 3) {
            $this->respond('helpscreen/eol.html.twig');

            return true;
        }

        $path = $reference->major === null ? null : $this->keys->getPath($reference->key);

        if ($path === null) {
            $this->respondNotFound();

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
     * @param   string  $key  The help key.
     *
     * @return  void
     */
    private function redirectToJoomla3Page(string $key): void
    {
        $url = $this->joomla3->getUrl($key);

        if ($url === null) {
            $this->respondNotFound(['overview' => $this->joomla3->getIndexUrl()]);

            return;
        }

        $application = $this->getApplication();

        $application->allowCache(true);

        // Not permanently: the pages can move, and browsers never forget a permanent redirect
        $application->setResponse(new RedirectResponse($url, 302, ['Cache-Control' => 'public, max-age=900']));
    }

    /**
     * Tell that there is no help page.
     *
     * @param   array<string, mixed>  $data  The data for the template.
     *
     * @return  void
     */
    private function respondNotFound(array $data = []): void
    {
        $this->respond('helpscreen/guide-missing.html.twig', $data, 404);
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
    private function respond(string $template, array $data = [], int $status = 200): void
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
