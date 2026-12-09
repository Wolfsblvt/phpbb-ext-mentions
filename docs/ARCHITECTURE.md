# Architecture

## Meaning

How the @Mention System is put together: its parts, the way one mention travels from the editor to a stored post,
a notification and a rendered link, what is stored where, and the rules that must hold across files. The single
idea behind the shape: a mention is resolved to a member id **once, when the text is saved**, inside phpBB's own
stored text; everything afterwards (notifying, displaying, editing) reads that id. This page describes the code
as it is on `main`. The reasons are in [DECISIONS.md](DECISIONS.md), the file list in
[PROJECT-MAP.md](PROJECT-MAP.md).

## Components

| Component | Responsibility | Talks to |
| --- | --- | --- |
| `core/text.php` | The `[mention]` BBCode; resolving written mentions after parsing; current names for editing; display data before rendering | phpBB's s9e text formatter, `core/users.php` |
| `core/users.php` | Who can be mentioned; lookups by id and by name; avatar address | phpBB's users table |
| `event/listener.php` | Connects the parts to phpBB's events: formatter, posting, approval, deletion, mark-read, editor setup | all other components |
| `notification/mention.php` | The notification type, built on phpBB's post notification | phpBB's notification manager, `core/text.php` |
| `controller/suggest.php` | The JSON answer to "who could this `@` be?" | `core/users.php`, phpBB's permissions |
| `styles/all/template/js/mentions.js` | The suggestion list in the editor | `controller/suggest.php` over HTTP |
| `acp/`, `migrations/`, `ext.php` | Settings page, installation, enabling and purging | phpBB's config and module tables |

## A mention end to end

1. **Typing.** The editor script watches the message textarea. On `@` it asks `GET /mentions/suggest` and shows
   the list. Picking a name writes `@Name` (or `[mention u=ID]Name[/mention]` where the board has switched typed
   `@Name` off).
2. **Saving.** phpBB parses the text. `text::resolve()` runs on `core.text_formatter_s9e_parse_after` and turns
   every way of writing a mention into a `MENTION` element with a `user_id` attribute in the stored XML. A
   mention that points at nobody becomes plain text again.
3. **Notifying.** The listener hands the post to phpBB's notification manager on submit, on the author's own
   edit, on approval, on deletion and on mark-read. The notification type reads the mentioned ids from the stored
   XML (`text::get_mentioned_user_ids()`), skipping mentions inside quotes, and lets phpBB filter the recipients
   by read permission and by their preferences.
4. **Displaying.** `text::add_display_data()` runs on `core.text_formatter_s9e_render_before` and adds the
   member's current name, colour, profile link and avatar; the XSL template defined in `text::configure()`
   renders them.
5. **Editing or quoting.** `text::refresh_names()` runs on `core.decode_message_before` and writes the members'
   current names into the text the writer gets, so saving it finds the same members again.

## Data and storage

- **Post text.** A mention lives in phpBB's stored post XML as `<MENTION user_id="N">`; with `alias="1"` when the
  writer chose a display text of their own. The extension has no table of its own.
- **Notifications.** Rows in phpBB's notification tables under the type
  `wolfsblvt.mentions.notification.type.mention`. Purging the extension removes the type.
- **Settings.** Eight keys in phpBB's config table under `wolfsblvt.mentions.*`, created by the migration
  `v2_0_0`.
- Nothing is cached beyond one request; `core/users.php` remembers member rows for the length of a request only.

## Boundaries

- **The suggestion endpoint** is the one entry point the extension adds. It answers registered members only (no
  guests, no bots) and only while suggestions are switched on. The posters of a topic are offered when the asker
  may read its forum (`f_read`). The search over all members runs only with `u_viewprofile` or one of the user
  administration permissions that open phpBB's own member list.
- **Written text is untrusted.** Only the `u` attribute and the unnamed attribute of `[mention]` are accepted from
  a writer. The attributes the template renders (name, colour, profile link, avatar) are filled in by the
  extension immediately before rendering and cannot be typed into a post.
- **Who is notified** is decided by phpBB: its post notification checks read permission and the member's
  preferences. The extension only supplies the ids.
- **No other server.** The editor script talks to the board only; no library or font is loaded from elsewhere.
- **`tools/env/exercise.php`** creates members and posts. It refuses to run outside the command line and is not
  part of an installed extension.

## Invariants

- A stored `MENTION` element always carries the id of a member who existed and was mentionable (a normal or
  founder account) when the text was saved.
- Display data never comes from stored or typed text; it is looked up at render time. A renamed member therefore
  shows the new name everywhere.
- Mention notifications of a post change only when the post is submitted, approved or deleted, or edited by its
  own author. An edit by somebody else never changes them, because the notification speaks in the author's name.
- Nothing inside `[code]`, and no mention inside a quote, notifies anybody.
- A post that is not visible notifies nobody.
- The extension changes no phpBB core file and adds no database table.

## Known compromises

- Between opening the editor and saving, the text holds only a name. A member renamed in exactly that time is not
  found when the text is saved.
- A notification that was already delivered stays when the post is later soft-deleted or its topic moves to a
  forum the member cannot read. phpBB's quote notification behaves the same way.
- Posts written under version 1.0 show their mentions only after phpBB has reparsed them once.
