# @Mention System

[![phpBB 3.3](https://img.shields.io/badge/phpBB-3.3-blue)](https://www.phpbb.com/)
[![PHP ≥ 7.4](https://img.shields.io/badge/PHP-%E2%89%A5%207.4-777bb4)](composer.json)
[![License: GPL-2.0-only](https://img.shields.io/badge/license-GPL--2.0--only-green)](license.txt)
[![Status: in development](https://img.shields.io/badge/status-in%20development-orange)](#status)

A phpBB extension (`wolfsblvt/mentions`) for mentioning other members in posts. Type `@`, pick a name, and
that member gets one of phpBB's own notifications.

![Typing @ in the quick reply box lists the people in the topic first](docs/assets/readme/editor-quick-reply.jpg)

## What it does

- **Suggestions while you type.** `@` opens a list under the cursor, in the full editor and in quick reply. People
  who posted in the topic come first, the most recent poster on top, with avatar and username colour. Arrow keys,
  Enter, Tab and Escape work; so do mouse and touch, and on a phone the list spans the editor. Members outside
  the topic are suggested only to somebody who may view the member list (phpBB's "Can view profiles" permission).
- **Native notifications.** A mentioned member gets a notification in phpBB's notification menu, and by e-mail if
  they choose so. It is one more line in their notification preferences and can be switched off there.
- **Only what the member may see.** Nobody is notified about a post in a forum they cannot read, or about a post
  that waits for approval. Approving the post sends the notification; deleting it takes the notification away.
- **Edits are quiet.** When the author edits a post, only the members it newly mentions are notified. Members
  already mentioned are not pinged again; a member removed from the post loses the notification. A moderator's
  edit of somebody else's post changes no notifications, as with phpBB's quote notification.
- **Mentions follow renames.** A mention stores the member's id. Old posts show the member's current name, colour
  and avatar.
- **Quotes do not ping.** A mention inside a quote notifies nobody a second time.

| In a post | On a phone |
| --- | --- |
| ![Mentions in posts: avatar, username colour, profile link](docs/assets/readme/posts.jpg) | ![The suggestion list on a phone](docs/assets/readme/editor-phone.jpg) |

## Writing a mention

| You write | You get |
| --- | --- |
| `@` and pick from the list | `@Name` in your text, a mention of that member |
| `@Name` typed out in full | a mention, if a member has exactly this name (names with spaces work) |
| `[mention]Name[/mention]` | a mention of the member with this name |
| `[mention="Name"]Nickname[/mention]` | a mention of *Name* that shows *Nickname*; the real name appears on hover |
| `[mention u=42]Nickname[/mention]` | the same by member id; what the list writes where typed `@Name` is switched off |

Text that names nobody stays ordinary text. Nothing inside `[code]` becomes a mention. The post remembers the
member, not the name: after a rename, old posts show the new name, also when they are opened for editing.

## Install

The extension is **in development** on `master` and has no release for phpBB 3.3 yet. To try it, copy the
repository to `ext/wolfsblvt/mentions` of a phpBB 3.3 board and enable *@Mention System* under
*ACP → Customise → Manage extensions*. The `tools/` and `docs/` folders are not needed on a board.

Requirements: phpBB 3.3, PHP 7.4 or newer, and no custom BBCode named `mention`.

Settings are under *ACP → Extensions → @Mention System*: recognising a typed `@Name`, allowing a nickname as display
text, a limit of mentions per post, linking and colouring, the inline avatar, and the suggestions. English and
German are included.

### Coming from version 1.0 (phpBB 3.1)

There is no update from version 1.0. On a board that still runs it, disable version 1.0 and delete its data
(*ACP → Customise → Manage extensions → Disable*, then *Delete data*) while its files are still in place, and
only then replace the files with version 2 and enable it. The settings start from their defaults.

The posts stay as they are, and all three ways of writing a mention from 1.0 keep working. Version 1.0 searched
post texts for mentions each time a post was displayed; version 2 resolves a mention once, when the post is
saved. Posts written under 1.0 therefore show their mentions again after phpBB has reparsed them: run
`php bin/phpbbcli.php reparser:reparse post_text` once. Reparsing sends no notifications.

## Status

Ported from the 2015 version for phpBB 3.1 and exercised on a local phpBB 3.3.19 board with PHP 8.3; what was and
was not exercised is listed in [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md#what-has-been-exercised). Not yet used on
a live board.

## More

- [docs/VISION.md](docs/VISION.md): what this extension is for, and what it leaves out.
- [docs/DECISIONS.md](docs/DECISIONS.md): why it is built the way it is.
- [docs/PROJECT-MAP.md](docs/PROJECT-MAP.md): where things are in the code.
- [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md): the local test board and how to exercise the extension.

## Licence

[GPL-2.0-only](license.txt). © 2015, 2026 Wolfsblvt.
