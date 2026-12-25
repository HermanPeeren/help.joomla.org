# Development

Set `guide.test_page` to `true` and open `/test` to try all help keys, versions and languages.

Don't request all pages in a row: the guide can block your address.

## Checks

| Command | Checks |
|---|---|
| `composer test` | PHPUnit tests; no web server or internet needed |
| `composer phpstan` | PHPStan, level 8 |
| `composer cs:check` | PSR-12 and strict types; `composer cs:fix` corrects them |
| `composer audit` | Known vulnerabilities in the packages |
| `npm test` in `tests/cypress` | [Cypress tests](#cypress) in a browser |

`.github/workflows/tests.yml` runs all of them for every pull request.

## Tests

| File in `tests` | Tests |
|---|---|
| `WebApplicationTest.php` | Whole requests: routes, error pages, security headers |
| `Controller/GuideHelpScreenControllerTest.php` | The answer for each kind of help key |
| `Guide/GuideClientTest.php` | Cache, failures and redirects of the guide |
| `Guide/GuidePageParserTest.php` | Cleaning of the pages |
| `Guide/HelpKeyScannerTest.php` | Finding help keys in a Joomla release |
| `Guide/HelpReferenceTest.php` | Reading `keyref` |
| `Guide/LanguageResolverTest.php` | Choice of the language |
| `DebugBar/DebugModeTest.php` | Who can see the debug bar |

## Cypress

The Cypress tests open the site in a browser. They need Node.js 20 or later. Run `composer install` in the main folder first, then:

```
cd tests/cypress
npm ci
npm test
```

`npm run open` shows the tests in a window.

The tests start everything they need and send no requests to real sites:

| File in `tests/cypress` | Contents |
|---|---|
| `server/guide.js` | Imitation of the guide. It can also fail or stay silent |
| `server/site.js` | Starts a copy of the site in `cache/cypress`, with its own configuration |
| `e2e` | The tests |

If PHP is not found, set `PHP_BINARY` to its path. `www/.htaccess` is not tested, because the copy runs on the web server of PHP.

## Debug mode

Set `system.debug` to `true` for a bar at the bottom of the page with the duration of each step, requests to the guide, log messages, templates and errors.

It only works in a browser on the same computer as the site, and with the development packages installed. In all other cases the setting is ignored.

## Styles

The source is in `assets/scss`. With the Node.js version from `package.json`:

```
npm ci
npm run build
bin/console template:generate-sri
```

Commit the result in `www/media`. `test.css` and `test.js` there are edited directly.

Templates can't contain inline scripts or styles, the [Content-Security-Policy](security.md#headers) blocks them.
