# Help keys

A help key without an entry in the lists gives "Help page not found".

## Joomla 4 and later: `etc/help-keys.json`

```json
"Articles:_Edit": "help-pages-references/articles/articles-edit"
```

Left the key (spaces are underscores, no version), right the path of the English page in the guide.

### New Joomla release

The workflow `.github/workflows/help-keys.yml` looks for new minor releases every day. It opens a pull request with the new keys. By hand:

```
bin/console help:update-keys /path/to/unpacked/joomla
```

Add `--dry-run` to only see the result.

The command reports:

| Report | What to do |
|---|---|
| New help keys | Check that the page is the right one |
| Help keys without a page | Write the page in the guide, or add the key with the path of another page |
| Pages that are not in the overview any more | Correct the path |

Never remove a key: sites with an older Joomla version still use it.

### A page in the guide has a new address

Correct the path in the list. Until then the page only works if the guide redirects the old address.

### A new translation

Nothing to do. It is found when the English page is read again, after `guide.lifetime`.

## Joomla 3: `etc/joomla3-help-pages.json`

The key and its file in the folder `joomla3.url`. The list only changes when a static page is added or renamed.
