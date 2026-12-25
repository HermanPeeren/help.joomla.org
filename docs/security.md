# Security

Report a vulnerability to [security@joomla.org](mailto:security@joomla.org), not in a public issue.

## Rules

Keep these when you change the code.

### Requests

- `keyref` and `lang` are only compared with lists. They are never part of an address, a file name or a page.
- Only `GET` and `HEAD` are accepted. Cookies are not used.
- Links in pages come from the configuration, never from the host name in the request.

### Requests to the guide

- Requests use cURL, or PHP streams if cURL is not installed. Both check the certificate of the guide. Don't use the socket transport: it follows every redirect.
- Only addresses that start with `guide.url` are requested. This also applies to redirects (at most 3) and translations.
- A page has to arrive within `guide.timeout`. After a failure the guide is left alone for a minute.
- The cache only contains known pages, so visitors can't fill it.

### Content of the guide

`GuidePageParser` keeps the elements and attributes on its list and removes everything else, such as scripts, forms, frames and `style` attributes. Links can only be `http`, `https` or `mailto`.

`guide.html.twig` shows this cleaned article with `|raw`. Don't use `|raw` anywhere else.

Everybody who can publish in the guide can put text in the help of every Joomla site.

### Errors and logs

- Error pages have a fixed text. Details are only in the log.
- Wrong requests of visitors are not logged at the normal level. An outage of the guide is logged once a minute. Logs are removed after `log.days`.

## Headers

`src/EventListener/SecurityHeadersSubscriber.php` adds the headers to every page. `www/.htaccess` adds them to the other files, and `Strict-Transport-Security` for help.joomla.org.

The Content-Security-Policy allows:

| Type | From |
|---|---|
| Scripts | This site |
| Styles and fonts | This site, the guide, cdn.joomla.org |
| Images | This site, the guide, \*.joomla.org |
| Frames | This site, the guide |

Every site can show the help in a frame. Joomla needs that, so there is no `X-Frame-Options` or `frame-ancestors`. For that reason there must never be a login or a form on this site.

## Checklist for a change

- Is there a new value from the visitor? Compare it with a list or a strict pattern.
- Is there a new address that is requested? It has to come from the configuration.
- Run all [checks](development.md#checks).
