<?php

/**
 * Joomla! Help Site
 *
 * @copyright  Copyright (C) 2026 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE
 */

namespace Joomla\Help\Service;

use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use Joomla\Help\Command\UpdateHelpKeysCommand;
use Joomla\Help\Controller\GuideHelpScreenController;
use Joomla\Help\Controller\GuideTestController;
use Joomla\Help\Controller\HelpScreenController;
use Joomla\Help\Guide\GuideClient;
use Joomla\Help\Guide\GuidePageParser;
use Joomla\Help\Guide\HelpKeys;
use Joomla\Help\Guide\HelpKeyMatcher;
use Joomla\Help\Guide\HelpKeyScanner;
use Joomla\Help\Guide\Joomla3Pages;
use Joomla\Help\Guide\LanguageResolver;
use Joomla\Help\WebApplication;
use Joomla\Http\HttpFactory;
use Joomla\Input\Input;
use Psr\Cache\CacheItemPoolInterface;
use Psr\Log\LoggerInterface;
use Twig\Environment;

/**
 * Service provider for the help pages of the guide
 */
class GuideProvider implements ServiceProviderInterface
{
    /**
     * Registers the service provider with a DI container.
     *
     * @param   Container  $container  The DI container.
     *
     * @return  void
     */
    public function register(Container $container)
    {
        $container->share(
            HelpKeys::class,
            static fn (): HelpKeys => new HelpKeys(JPATH_ROOT . '/etc/help-keys.json')
        );

        $container->share(
            LanguageResolver::class,
            static function (Container $container): LanguageResolver {
                $config = $container->get('config');

                return new LanguageResolver(
                    (string) $config->get('guide.language', LanguageResolver::SOURCE_CMS),
                    (array) $config->get('guide.fallbacks', [])
                );
            }
        );

        $container->share(
            GuideClient::class,
            static function (Container $container): GuideClient {
                $config  = $container->get('config');
                $baseUrl = rtrim((string) $config->get('guide.url', 'https://guide.joomla.org'), '/');

                // A connector of its own: the client checks redirects itself
                $http = $container->get(HttpFactory::class)->getHttp(
                    ['follow_location' => false, 'userAgent' => 'HelpProxy/3.0']
                );

                return new GuideClient(
                    $http,
                    $container->get(CacheItemPoolInterface::class),
                    new GuidePageParser($baseUrl),
                    $container->get(LoggerInterface::class),
                    $baseUrl,
                    (int) $config->get('guide.lifetime', 3600),
                    (int) $config->get('guide.timeout', 8)
                );
            }
        );

        $container->share(
            Joomla3Pages::class,
            static fn (Container $container): Joomla3Pages => new Joomla3Pages(
                JPATH_ROOT . '/etc/joomla3-help-pages.json',
                (string) $container->get('config')->get('joomla3.url', 'https://guide.joomla.org/help3')
            )
        );

        $container->share(
            GuideHelpScreenController::class,
            static function (Container $container): GuideHelpScreenController {
                $config = $container->get('config');

                $controller = new GuideHelpScreenController(
                    $container->get(HelpScreenController::class),
                    $container->get(HelpKeys::class),
                    $container->get(GuideClient::class),
                    $container->get(LanguageResolver::class),
                    $container->get(Environment::class),
                    (bool) $config->get('guide.enabled', false),
                    $config->get('joomla3.source', 'wiki') === 'static' ? $container->get(Joomla3Pages::class) : null
                );

                $controller->setApplication($container->get(WebApplication::class));
                $controller->setInput($container->get(Input::class));

                return $controller;
            }
        );

        $container->share(
            GuideTestController::class,
            static function (Container $container): GuideTestController {
                $config = $container->get('config');

                $controller = new GuideTestController(
                    $container->get(HelpKeys::class),
                    $container->get(Environment::class),
                    (bool) $config->get('guide.test_page', false),
                    $config->get('joomla3.source', 'wiki') === 'static' ? $container->get(Joomla3Pages::class) : null
                );

                $controller->setApplication($container->get(WebApplication::class));
                $controller->setInput($container->get(Input::class));

                return $controller;
            }
        );

        $container->share(
            UpdateHelpKeysCommand::class,
            static fn (Container $container): UpdateHelpKeysCommand => new UpdateHelpKeysCommand(
                $container->get(HelpKeys::class),
                $container->get(GuideClient::class),
                new HelpKeyScanner(),
                new HelpKeyMatcher()
            )
        );
    }
}
