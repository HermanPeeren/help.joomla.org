# How it works

Joomla opens an address like this for a Help button:

```
https://help.joomla.org/proxy?keyref=Help62:Articles&lang=nl
```

`Help62` is the version (6.2), `Articles` the help key, `nl` the language.

## Joomla 4 and later

1. `etc/help-keys.json` gives the path of the English page for the key.
2. That page is read from the guide, or from the cache.
3. The addresses of its translations are in the `hreflang` links of the page. The best language is chosen, see [the language settings](configuration.md#language).
4. The translation is read in the same way. If that fails, the English page is shown.
5. Only the article is used. It is cleaned and shown in `templates/helpscreen/guide.html.twig`.

When the guide can't be reached, the older version from the cache is shown (kept for 30 days). Without one the visitor gets a message. After a failure the guide is left alone for a minute.

## Joomla 3

`etc/joomla3-help-pages.json` gives the file for the key. The visitor is redirected to that file in the folder `joomla3.url`.

## Other requests

| Request | Answer |
|---|---|
| Help key of Joomla 1.0 to 2.5, or `?task=findkey` | Notice that the version is no longer supported |
| Unknown help key | "Help page not found", status 404 |
| Any other address | Redirect to guide.joomla.org |

`/proxy/index.php` works the same as `/proxy`; older Joomla versions use it.

## Where the code is

| Folder or file | Contents |
|---|---|
| `src/Service` | Wiring of all classes; the routes are in `ApplicationProvider.php` |
| `src/Controller/GuideHelpScreenController.php` | Handles `/proxy` |
| `src/Guide/HelpReference.php` | Reads the version and the key from `keyref` |
| `src/Guide/GuideClient.php` | Requests to the guide, cache, failures |
| `src/Guide/GuidePageParser.php` | Takes the article from a page and cleans it |
| `src/Guide/LanguageResolver.php` | Chooses the language |
| `src/EventListener` | Error pages and security headers |
| `src/Command` | Commands of `bin/console` |
| `templates/helpscreen` | All pages |
