# Project map

## Meaning

Where each responsibility of the extension lives, and how a mention travels through the code. Layout only; the
reasons are in [DECISIONS.md](DECISIONS.md).

## The path of a mention

1. **Typing.** `styles/all/template/js/mentions.js` watches the message textarea. On `@` it asks
   `GET /mentions/suggest` (`controller/suggest.php`) and shows the list. Picking writes
   `@Name` (or `[mention u=ID]Name[/mention]` where the board has switched typed `@Name` off).
2. **Saving.** phpBB parses the text. `core/text.php::resolve()` runs on `core.text_formatter_s9e_parse_after`
   and turns every form of a mention into a `MENTION` element with a `user_id` attribute in the stored XML.
   A mention that points at nobody becomes plain text again.
   When a stored text is opened for editing or quoting, `refresh_names()` runs on `core.decode_message_before`
   and writes the members' current names into it.
3. **Notifying.** `event/listener.php` hands the post to phpBB's notification manager on submit, edit, approval,
   deletion and mark-read. `notification/mention.php` reads the mentioned ids from the stored XML
   (`core/text.php::get_mentioned_user_ids()`) and lets phpBB filter by read permission and preferences.
4. **Displaying.** `core/text.php::add_display_data()` runs on `core.text_formatter_s9e_render_before` and adds
   the member's current name, colour, profile link and avatar; the XSL template in `core/text.php::configure()`
   renders them.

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
| `tools/env/` | Local Docker test board and the exercise script; not part of an installed extension |

## Settings

Stored in phpBB's config table under `wolfsblvt.mentions.*`: `active_at`, `active_bbcode_text`,
`maximum_at_mentions_per_post`, `replace_in_text`, `image_inline`, `autocomplete_enabled`,
`autocomplete_topic_posters`, `min_posts_suggest`. The names come from version 1.0; what each one means today is
written next to it in `language/en/info_acp_mentions.php`.
