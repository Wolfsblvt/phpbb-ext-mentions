# @Mention System

[![phpBB 3.3](https://img.shields.io/badge/phpBB-3.3-009BDF)](https://www.phpbb.com/)
[![PHP 7.4 to 8.3](https://img.shields.io/badge/PHP-7.4%20to%208.3-777BB4)](composer.json)
[![License: GPL-2.0-only](https://img.shields.io/badge/license-GPL--2.0--only-3DA639)](license.txt)
[![Release: none for phpBB 3.3 yet](https://img.shields.io/badge/release-none%20for%203.3%20yet-D4A017)](#install)

**Type `@`, pick a name, and that member finds out.**

A phpBB extension (`wolfsblvt/mentions`) for mentioning other members in posts. The list of names appears while
you type and starts with the people already in the topic. The mentioned member gets one of phpBB's own
notifications, and nobody else is bothered.

It runs on phpBB 3.3. There is no packaged release yet: you install it from this repository, and it has not run
on a live board so far.

**[Install it](#install)** · [Ways to write a mention](#writing-a-mention) · [Report a problem](https://github.com/Wolfsblvt/phpbb-ext-mentions/issues/new/choose) · [Contribute](CONTRIBUTING.md)

![Typing @ in the quick reply box lists the people in the topic first](docs/assets/readme/editor-quick-reply.jpg)

## What it does

- **Suggestions while you type.** `@` opens a list under the cursor, in the full editor and in quick reply. People
  who posted in the topic come first, the most recent poster on top, with avatar and username colour. Keyboard,
  mouse and touch all work, and on a phone the list spans the editor.
- **Native notifications.** A mentioned member gets a notification in phpBB's notification menu, and by e-mail if
  they choose so. It is one more line in their notification preferences and can be switched off there.
- **Only what the member may see.** Nobody is notified about a post in a forum they cannot read, or about a post
  that waits for approval. Approving the post sends the notification; deleting it takes the notification away.
- **Edits are quiet.** When the author edits a post, only the members it newly mentions are notified, and a member
  removed from the post loses the notification. A moderator's edit of somebody else's post changes no
  notifications.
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

Text that names nobody stays ordinary text. Nothing inside `[code]` becomes a mention.

## Install

You need phpBB 3.3, PHP 7.4 to 8.3, and no custom BBCode named `mention` on the board.

1. Download the [ZIP of `main`](https://github.com/Wolfsblvt/phpbb-ext-mentions/archive/refs/heads/main.zip) and
   copy the contents of its top folder to `ext/wolfsblvt/mentions` on the board, so that
   `ext/wolfsblvt/mentions/composer.json` exists. The ZIP leaves out the development folders `docs/`, `tools/`
   and `.github/`; a Git checkout works too.
2. In the administration panel, open *Customise → Manage extensions* and enable *@Mention System*.
3. Write `@` in a reply. The list of names should open.

The settings are under *Extensions → @Mention System*: recognising a typed `@Name`, nicknames as display text, a
limit of mentions per post, linking and colouring, the inline avatar, and the suggestions. English and German are
included.

What has been checked so far, and what has not, is listed in
[docs/DEVELOPMENT.md](docs/DEVELOPMENT.md#what-has-been-exercised).

### Coming from version 1.0 (phpBB 3.1)

There is no update from version 1.0. On a board that still runs it:

1. Disable version 1.0 and delete its data (*Manage extensions → Disable*, then *Delete data*) while its files are
   still in place.
2. Replace the files with this version and enable it. The settings start from their defaults.
3. Run `php bin/phpbbcli.php reparser:reparse post_text` once. Posts written under 1.0 show their mentions again
   afterwards, in all three old ways of writing them. Reparsing sends no notifications.

## Permissions and data

- The suggestion list offers members from outside the topic only to somebody who may view the member list
  (phpBB's *Can view profiles* permission). Without it, only the posters of a topic the member can read are offered.
- Guests and bots get no suggestions.
- The extension adds no database tables. A mention is stored in the post text as the member's id, notifications
  are phpBB's own, and the settings live in phpBB's configuration.
- It loads no third-party scripts and makes no requests of its own to other servers.

To report a security problem privately, see [SECURITY.md](SECURITY.md).

## Help and contributing

Problems and ideas go to the [issue tracker](https://github.com/Wolfsblvt/phpbb-ext-mentions/issues). Translations
and fixes are welcome as pull requests; [CONTRIBUTING.md](CONTRIBUTING.md) says how to set up the test board and
what a change should come with. This is a spare-time project with one maintainer, so answers can take a while.

## Documentation

- [CHANGELOG.md](CHANGELOG.md): what changed between versions.
- [docs/VISION.md](docs/VISION.md): what this extension is for, and what it leaves out.
- [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): how a mention travels from the editor to a notification, and what
  must always hold.
- [docs/DECISIONS.md](docs/DECISIONS.md): why it is built the way it is.
- [docs/PROJECT-MAP.md](docs/PROJECT-MAP.md): where things are in the code.
- [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md): the local test board and how to exercise the extension.

An open-source project from Wolfsblvt Works.

## License

Licensed under [GPL-2.0-only](license.txt), the licence phpBB itself uses: you may use, change and share the
extension, and shared changes stay under the same licence.
