# Project map

## Meaning

Where each responsibility of the extension lives in the repository, and which files belong to an installed
extension. Layout only: how the parts work together is in [ARCHITECTURE.md](ARCHITECTURE.md), the reasons are in
[DECISIONS.md](DECISIONS.md).

## Files

| Path | Responsibility |
| --- | --- |
| `core/text.php` | The `[mention]` BBCode, resolving after parsing, display data before rendering |
| `core/users.php` | Who is mentionable; lookups by id and name; avatar address |
| `event/listener.php` | Wiring to phpBB events: formatter, notifications, editor setup |
| `notification/mention.php` | The notification type, built on phpBB's post notification |
| `controller/suggest.php` | JSON suggestions; topic posters first |
| `acp/`, `adm/style/` | Settings page |
| `migrations/` | `v2_0_0`: settings and ACP module of a fresh installation; nothing is carried over from version 1.0 |
| `ext.php` | Enable conditions; enabling, disabling, purging the notification type |
| `language/en`, `language/de` | Texts and e-mail templates |
| `styles/all/` | Template events, editor script, stylesheet; works with any style |
| `config/` | Services and the suggestion route |
| `composer.json`, `license.txt` | Package name, version and requirements as phpBB reads them; the licence text under the file name phpBB expects |
| `tools/env/` | Local Docker test board and the exercise script; not part of an installed extension |
| `docs/` | This documentation; `docs/assets/readme/` holds the screenshots the README shows |
| `.github/` | Issue forms and the pull request template |

Everything from `tools/env/` down in this table, and `AGENTS.md`, `CONTRIBUTING.md` and `SECURITY.md`, is marked
`export-ignore` in `.gitattributes`: a ZIP of the repository contains only what a board needs.

## Settings

Stored in phpBB's config table under `wolfsblvt.mentions.*`: `active_at`, `active_bbcode_text`,
`maximum_at_mentions_per_post`, `replace_in_text`, `image_inline`, `autocomplete_enabled`,
`autocomplete_topic_posters`, `min_posts_suggest`. The names come from version 1.0; what each one means today is
written next to it in `language/en/info_acp_mentions.php`.
