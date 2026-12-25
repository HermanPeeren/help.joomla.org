# Joomla Help Site

This application is the code powering the [help.joomla.org](https://help.joomla.org) website. Its purpose is to render the help screens used in the Joomla! CMS and display a landing page for the now retired version of this site.

## Requirements

* PHP 8.3+
* Composer
* Apache with mod_rewrite enabled and configured to allow the .htaccess file to be read
* If changing web assets, NPM is required

## Installation

1. Clone this repo on your web server
2. Run the `composer install` command to install all dependencies
3. Copy `etc/config.dist.json` to `etc/config.json` and configure your environment

## Modifying Web Assets

The web assets (CSS and images) are compiled and processed with [Vite](https://vite.dev/). The primary source for all assets is the `assets` directory; the build places the compiled assets into the `www/media` directory, together with `www/media/manifest.json`, which holds the cache-busting hashes used by the application.

Building the assets requires [Node.js](https://nodejs.org/) and [NPM](https://www.npmjs.com/) in the versions listed under `engines` in `package.json`. Install the dependencies with `npm ci`. Three scripts are available:

* `npm run build` will compile assets for production, which includes minification; the compiled assets must be committed to this repository with the production configuration
* `npm run dev` will compile the assets without production optimizations
* `npm run watch` is the same as the `dev` script but rebuilds whenever a source file changes

This site makes use of [Subresource Integrity (SRI)](https://developer.mozilla.org/en-US/docs/Web/Security/Subresource_Integrity), therefore the integrity hashes must be regenerated after compiling assets. This can be done by running the `bin/console template:generate-sri` command.

## Additional Configuration

The application optionally supports several additional configuration values which affect the application's behavior, to include:

* Caching - The `symfony/cache` package is used to provide a caching API to store data. The supported configuration values are under the `cache` key in the configuration and include:
    * `enabled` - Is the cache enabled?
    * `lifetime` - The lifetime (in seconds) of the cache data
    * `adapter` - The cache adapter to use; the currently supported values can be found in the [CacheProvider](src/Service/CacheProvider.php)
    * `namespace` - A unique namespace (or key prefix) for the application's cache, useful if using a shared cache source with other systems
* Debug - The `system.debug` configuration key can be set to true or false to enable the application's debug mode
* Error Reporting - The `system.error_reporting` configuration key can be set to a valid bitmask to be passed into the `error_reporting()` function
* Logging - The application's logging levels can be fine tuned by adjusting the `log` configuration keys:
    * `log.level` - The default logging level to use for all application loggers
    * `log.application` - The logging level to use specifically for the `monolog.handler.application` logger; defaults to the `log.level` value
* Template - The `twig/twig` package is used for the application's templates
    * `template.debug` - Flag to enable Twig's debug functionality, when enabled the caching functionality is not available
    * `template.cache.enabled` - Flag to enable Twig's caching functionality, defaults to false
    * `template.cache.path` - The path relative to the repo root where cached Twig files should be stored, defaults to `cache/twig`
* Wiki Integration - Some behaviors for the remote MediaWiki integration can be configured with the following configuration keys:
    * `help.wiki` - The base URL of the MediaWiki instance to interface with, defaults to `https://docs.joomla.org`
    * `help.wiki_max_redirects` - The number of wiki page redirects that will be followed, defaults to 5

## Help pages from the guide

The help pages of Joomla 4 and later can come from [guide.joomla.org](https://guide.joomla.org) instead of the wiki. This is off by default; set `guide.enabled` to `true` in `etc/config.json` to switch it on, and back to `false` to use the wiki again.

| Setting | Meaning |
|---|---|
| `guide.enabled` | Take the help pages of Joomla 4 and later from the guide |
| `guide.url` | The address of the guide |
| `guide.language` | `cms`: the language sent by the CMS, the browser only chooses the variant (`pt-BR` or `pt-PT`). `browser`: the languages of the browser come first |
| `guide.fallbacks` | Extra fallbacks, e.g. `{"gl-ES": "es-ES"}`. Without them a variant falls back on the main variant (`de-AT` on `de-DE`), then on English |
| `guide.lifetime` | How long a page is shown before the guide is asked again, in seconds. Needs `cache.enabled` |
| `guide.timeout` | The maximum duration of a request to the guide, in seconds |
| `guide.test_page` | Make `/test` available: a page to try all help keys and languages. Not for the live site |

The languages are not listed anywhere in this repository: the address of each translation is read from the `hreflang` links in the English page.

### Joomla 3

The help pages of Joomla 3 are not revised any more. There is a static copy, in English, outside the CMS of the guide. Set `joomla3.source` to `static` to redirect to it; with `wiki`, the default, the pages come from the wiki. This does not depend on `guide.enabled`.

| Setting | Meaning |
|---|---|
| `joomla3.source` | `wiki` or `static` |
| `joomla3.url` | The address of the folder with the static pages |

The help keys and their files are in `etc/joomla3-help-pages.json`.

### The list of help keys

Only the help keys in `etc/help-keys.json` are shown. Add the keys of a new Joomla release with:

```
bin/console help:update-keys /path/to/unpacked/joomla
```

The command finds the page for a new key by its name and reports the keys that need a page or have to be added by hand. Without a path it only checks that all pages still exist. The workflow `.github/workflows/help-keys.yml` does this every day and opens a pull request for a new minor release.

### Tests

```
composer test
```
