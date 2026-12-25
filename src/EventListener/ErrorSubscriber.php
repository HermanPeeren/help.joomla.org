<?php

declare(strict_types=1);

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2016 - 2017 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 *
 * Portions of this code are derived from the previous help screen proxy component,
 * please see https://github.com/joomla-projects/help-proxy for attribution
 */

namespace Joomla\Help\EventListener;

use Joomla\Application\ApplicationEvents;
use Joomla\Application\Event\ApplicationErrorEvent;
use Joomla\Application\WebApplication;
use Joomla\Event\SubscriberInterface;
use Joomla\Router\Exception\MethodNotAllowedException;
use Laminas\Diactoros\Response\HtmlResponse;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Twig\Environment;

/**
 * Error handling event subscriber
 */
final class ErrorSubscriber implements SubscriberInterface
{
    /**
     * Event subscriber constructor.
     *
     * @param   Environment      $twig    The Twig environment
     * @param   LoggerInterface  $logger  The logger
     */
    public function __construct(
        private readonly Environment $twig,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Returns an array of events this subscriber will listen to.
     *
     * @return  array<string, string>
     */
    public static function getSubscribedEvents(): array
    {
        return [
            ApplicationEvents::ERROR => 'handleError',
        ];
    }

    /**
     * Handle application errors.
     *
     * @param   ApplicationErrorEvent  $event  Event object
     *
     * @return  void
     */
    public function handleError(ApplicationErrorEvent $event): void
    {
        /** @var WebApplication $app */
        $app   = $event->getApplication();
        $error = $event->getError();

        $status = $this->getStatus($error);

        // Anyone can cause a client error, and the guide client has logged why the guide is not available (503).
        // At the normal level these would fill the log.
        $this->logger->log(
            $status < 500 || $status === 503 ? LogLevel::INFO : LogLevel::ERROR,
            sprintf('Status %d: uncaught %s.', $status, $error::class),
            ['exception' => $error]
        );

        $app->allowCache(false);
        $app->setResponse(new HtmlResponse($this->twig->render('helpscreen/error.html.twig', ['status' => $status]), $status));

        if ($error instanceof MethodNotAllowedException) {
            $app->setHeader('Allow', implode(', ', $error->getAllowedMethods()));
        }
    }

    /**
     * Get the HTTP status for an error. Everything without an HTTP error status is an internal error.
     *
     * @param   \Throwable  $error  The error.
     *
     * @return  int
     */
    private function getStatus(\Throwable $error): int
    {
        $code = $error->getCode();

        return \is_int($code) && $code >= 400 && $code <= 599 ? $code : 500;
    }
}
