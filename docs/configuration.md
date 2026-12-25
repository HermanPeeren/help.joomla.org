# Configuration

The settings are in `etc/config.json`. `etc/config.dist.json` has the defaults.

After a change in `guide` run `bin/console cache:clear`.

## Help pages

| Setting | Default | Meaning |
|---|---|---|
| `guide.url` | `https://guide.joomla.org` | Address of the guide |
| `guide.language` | `cms` | See [Language](#language) |
| `guide.fallbacks` | `{}` | Extra fallbacks between languages |
| `guide.lifetime` | `3600` | Seconds before a page is read from the guide again; needs `cache.enabled` |
| `guide.timeout` | `8` | Maximum seconds for a page from the guide |
| `guide.test_page` | `false` | Switches on `/test`, a page to try all help keys and languages. Not for the live site |
| `joomla3.url` | `https://guide.joomla.org/help3` | Folder with the static pages of Joomla 3 |

## Language

`guide.language` is one of:

- `cms`: the language Joomla sends. If that is only `pt`, the browser decides between `pt-BR` and `pt-PT`.
- `browser`: the languages of the browser first, then the one Joomla sends.

If there is no translation in that language: the fallback from `guide.fallbacks`, the main variant (`de-DE` for `de-AT`), any other variant, English.

Example of fallbacks: `{"gl-ES": "es-ES", "ca-ES": "es-ES"}`

## Cache and logs

| Setting | Default | Meaning |
|---|---|---|
| `cache.enabled` | `false` | Keeps pages in the cache. **Always `true` on a live site** |
| `cache.adapter` | `file` | `file`, `runtime` (one request only) or `none` |
| `cache.filesystem.path` | `cache` | Folder for the files |
| `cache.lifetime` | `900` | Seconds; the pages of the guide have their own lifetime |
| `cache.namespace` | `jhelp` | Prefix, for a cache shared with another site |
| `template.cache.enabled` | `false` | Keeps compiled templates. `true` on a live site |
| `template.cache.path` | `cache/twig` | Folder for compiled templates |
| `log.level` | `error` | Lowest level in the log. `info` also logs wrong requests of visitors |
| `log.days` | `14` | Number of days that logs are kept |

## Other

| Setting | Default | Meaning |
|---|---|---|
| `security.report_url` | empty | Where browsers report violations of the Content-Security-Policy |
| `system.debug` | `false` | [Debug mode](development.md#debug-mode) |
| `system.error_reporting` | `0` | Value for PHP's `error_reporting()` |
| `template.debug` | `false` | Debug functions in templates; switches the template cache off |
