# Joomla Help Site

The code of [help.joomla.org](https://help.joomla.org). It finds the help page for a Help button in Joomla:

| Joomla | Help page |
|---|---|
| 4 and later | From [guide.joomla.org](https://guide.joomla.org), in the language of the user if there is a translation |
| 3 | A static copy in English; the site redirects to it |
| 1.0 to 2.5 | A notice that this version is no longer supported |

## Installation

Requirements: PHP 8.3 or later with DOM and cURL (or `allow_url_fopen` switched on), Composer, and Apache with `mod_rewrite` and `.htaccess` files allowed.

1. Clone this repository.
2. Run `composer install` (on a server: `composer install --no-dev -o -a`).
3. Copy `etc/config.dist.json` to `etc/config.json`.
4. Point the web server to the folder `www`, and make `cache` and `logs` writable.
5. Open `/proxy?keyref=Help62:Articles&lang=en`.

## Documentation

- [How it works](docs/how-it-works.md): what happens with a request, and where the code is
- [Configuration](docs/configuration.md): all settings
- [Help keys](docs/help-keys.md): new Joomla releases, changed pages, Joomla 3
- [Deployment](docs/deployment.md): updating the live site, logs, problems
- [Development](docs/development.md): checks, tests, debug mode, styles
- [Security](docs/security.md): the rules the code follows
