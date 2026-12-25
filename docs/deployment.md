# Deployment

Every push to `master` updates the live site: Drone runs the checks in `.drone.yml` and then `bin/console update:server` on the server.

A change in `.drone.yml` needs a new signature by somebody with access to Drone.

## What `update:server` does

1. `git pull --ff-only`
2. `composer install --no-dev -o -a`
3. `bin/console twig:reset-cache`
4. `bin/console cache:clear`

`etc/config.json` is not in the repository. Add new settings on the server by hand.

## Settings for a live site

- `cache.enabled` and `template.cache.enabled`: `true`
- `guide.test_page` and `system.debug`: `false`

The server must be able to reach `guide.url`. The guide must allow the site to use its fonts (`Access-Control-Allow-Origin`), otherwise some icons are missing.

## Check after an update

| Address | Result |
|---|---|
| `/proxy?keyref=Help62:Articles&lang=nl` | Dutch page |
| `/proxy?keyref=Help310:Content_Article_Manager` | Static page of Joomla 3 |
| `/proxy?keyref=Help25:Content` | Notice that the version is no longer supported |

## Go back to the previous version

Revert the commit on `master`. The revert is deployed like any other change.

## Problems

The log is `logs/app-<date>.log`.

| Problem | Cause |
|---|---|
| "The help page is not available at the moment" | The guide can't be reached, or the page has no article. See the log |
| "Help page not found" | The key is not in [the list](help-keys.md) |
| A change in the guide is not visible | The page is in the cache. Wait for `guide.lifetime` or run `bin/console cache:clear` |
| "The help site is not available at the moment" | `etc/config.json` is missing or invalid. See the PHP error log |
| "This installation is not properly set up" | Run `composer install` |
| No layout | The style file does not match `www/media/sri-manifest.json`, see [Styles](development.md#styles) |
| Old layout or text after an update | Run `bin/console twig:reset-cache` |
