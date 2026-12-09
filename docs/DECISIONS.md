# Decisions

## Meaning

The choices that shape this extension and cannot be read off the code, each with its reason and what was rejected.
Newest first. Routine implementation detail is not recorded here.

## 2026-12-09: A public project with direct maintainer commits until the first release

**Decision.** The repository is set up for people who find the extension and want to use or improve it: a README
as front door, `CONTRIBUTING.md`, `SECURITY.md` with GitHub's private vulnerability reporting as receiver, issue
forms, a pull request template, and labels from the owner's shared label language. Contributors from outside
send pull requests. The maintainer commits to `main` directly; `main` refuses deletion, force pushes and merge
commits.

**Why.** The owner wants the extension published and discoverable. Direct commits fit a founder-controlled
project with no phpBB 3.3 release and nobody relying on `main` yet. With the first official release, or once
people visibly depend on the extension, maintainer work moves to pull requests as the ordinary route; that is
the owner's standing rule for his public projects.

**Left out on purpose.** A code of conduct (no community exists whose conduct somebody could moderate),
`CODEOWNERS` (one maintainer), funding metadata, Dependabot version updates (the only dependency is phpBB's
installer plugin), size labels (they need an automation that measures pull requests, and none runs here), and
continuous integration (see the next point).

**Open.** There is no automated test run on GitHub. The exercise script needs a running board; whether it should
run in GitHub Actions, and whether phpBB's own extension test framework is added for a phpbb.com submission, is
undecided.

## 2026-12-09: The licence file stays `license.txt`

**Decision.** The licence text is in `license.txt`, not in `LICENSE`.

**Why.** phpBB's extension packaging rules and its validator look for exactly that file name in an extension's
root. GitHub recognises the licence under this name as well.

## 2026-12-09: No update path from version 1.0

**Decision.** Version 2 installs as a new extension. Its single migration creates the current settings and the
ACP module; nothing reads or converts the settings or notifications of version 1.0. A board that still runs
version 1.0 disables it and deletes its data first. Post content is not affected: mentions written under 1.0 are
resolved when phpBB reparses the posts. Decided by Wolfsblvt.

**Consequence.** The migrations `v1_0_0_configs` and `v1_0_0_data_module` were removed. Deleting the data of
version 1.0 has to happen while its files are still in place, because phpBB reverts an extension's migrations
from its files.

## 2026-12-09: Develop the port in the open

The repository was unarchived and renamed `phpbb-ext-mentions`, and the port was developed on a public feature
branch instead of in private. Tags, releases and a phpbb.com submission remain separate decisions of the owner.
Decided by Wolfsblvt.

The port was merged on 2026-12-09 on the owner's word, after one security review and both of its findings fixed.
The same day the default branch got the owner's standard name `main` (it was `master` before) and the feature
branch was deleted. `main` is the only durable branch.

## 2026-12-09: A mention is resolved once, when the text is saved

**Decision.** Every way of writing a mention becomes one element in phpBB's stored text, `MENTION` with a
`user_id`. The work happens after parsing (`core.text_formatter_s9e_parse_after`), on the parsed XML.

**Why.** Version 1.0 searched every displayed post for mentions against the full member list, on each page view.
That was slow, and a mention was only a name: it broke on rename and could attach itself to another member.
phpBB 3.2 replaced the formatter, so the display-time approach had no place to live any more. Working on the
parsed XML rather than the raw text means code blocks, links and e-mail addresses are already recognised and are
left alone without extra rules.

**Rejected.** Rewriting the raw text before parsing (cannot tell a code block from prose). A custom formatter
plugin for `@Name` (usernames may contain spaces and punctuation, so they cannot be matched by a pattern; they
must be looked up).

## 2026-12-09: The id is stored, the name is looked up when displaying

**Decision.** The stored element keeps only the member's id (and a flag when the writer chose a different display
text). Name, colour, profile link and avatar are added each time the text is rendered
(`core.text_formatter_s9e_render_before`), with one query per text.

**Why.** A rename, a new colour or a new avatar shows up in old posts, and a deleted member's mention falls back
to plain text. The display attributes are declared in the BBCode with a filter that rejects every typed value, so
a writer cannot forge a link or a name; that is the same technique phpBB 4 uses for its own mentions.

## 2026-12-09: The editor inserts plain `@Name`

**Decision.** Picking a suggestion writes `@Name`, nothing else. The member is found by that name when the post
is saved. When a stored post is opened for editing or quoting, the names of its mentions are replaced by the
members' current names first (`core.decode_message_before`). Decided by Wolfsblvt after seeing both variants on
the test board.

**Why.** The first version of the port wrote `[mention u=42]Name[/mention]`, because a bare `@Name` cannot carry
an id and editing a post after a rename would otherwise look the old name up again. That put markup into every
ordinary sentence. Bringing the names up to date at the moment of editing keeps the member without showing an id
to the writer.

**Consequence.** `[mention u=ID]Text[/mention]` remains as a way of writing: the editor uses it where the board
has switched the recognition of typed `@Name` off, and a mention with a display text of its own is rewritten to
it when edited, so it stays with its member. `u=` instead of `[mention=42]` because the unnamed attribute already
means "username" in version 1.0 syntax, and a username can be a number.

**Known limit.** Between loading the editor and saving, the text holds only a name. If a member is renamed in
exactly that time, that one mention becomes plain text. When one member's name is the beginning of another's
("Anna" and "Anna Lena"), `@Anna Lena` always means the longer name.

## 2026-12-09: Notifications behave like phpBB's quote notification

**Decision.** The notification type extends phpBB's post notification and is sent, updated and removed at the same
moments as "someone quotes you": on submit, on the author's own edit (only the difference), on approval, on
deletion, on mark-read. An edit by anybody else, such as a moderator, leaves the notifications as they are.

**Why.** Members already understand that behaviour, and phpBB's own recipient filter (read permission, the
member's preferences) is reused instead of rebuilt. Mentions inside a quote are skipped so quoting does not ping
the same people again. The notification says "the author mentioned you"; a moderator adding a name to the post
must not make the author say that, and phpBB guards its quote notification the same way. Notifying in the
moderator's name was considered and not chosen.

**Known limit, shared with phpBB's quote notification.** A notification that was already delivered stays when the
post is later soft-deleted or its topic is moved to a forum the member cannot read; following it then ends at
phpBB's permission message.

## 2026-12-09: Members outside the topic are suggested only with `u_viewprofile`

**Decision.** The suggestion endpoint searches all members only for somebody who may view phpBB's member list
(`u_viewprofile`, or one of the user administration permissions that open the member list in phpBB itself).
Without it, the endpoint offers only the people who posted in the topic, provided the asker can read that topic.

**Why.** A search over all members by name, with colour and avatar, is a member list. A board that denies a
member the member list would otherwise have it enumerable through this endpoint. The posters of a readable topic
are already visible to that member on the topic page.

## 2026-12-09: Own small editor script instead of At.js and Caret.js

**Decision.** The bundled At.js and Caret.js (2015, jQuery plugins) were removed. The suggestion list is about 350
lines of plain JavaScript in this repository, with no dependency and no build step.

**Why.** Both libraries are unmaintained. The needed behaviour is small: find the `@` before the cursor, ask the
server, show a list at the cursor, handle keys and taps. Suggestions always come from the server with a short
delay and a per-page cache; version 1.0's option to preload the whole member list was dropped because it does not
scale and exposes the list to every page view.

**Rejected.** Tribute.js, which the Simple Mentions extension uses: a capable library, but one more third-party
bundle to track for a small job, and the topic-first ordering and phone layout had to be written either way.

## 2026-12-09: Settings that were removed

Not taken over from version 1.0: `active_bbcode` (the BBCode is now the stored form and cannot be off),
`autocomplete_autoclose_bbcode` and `autocomplete_remote_load` (editor behaviour that no longer exists).
`min_posts_suggest` now limits only the
suggestions and defaults to 0: a member with fewer posts can still be mentioned by name.
`maximum_at_mentions_per_post` now counts every mention in a post, whichever way it was written.

## 2026-12-08: Revive this extension rather than adopt another

For the renewal of the author's board, continuing this extension was chosen over adopting the Simple Mentions
lineage (`paul999/mention`, continued by MoeMorox). That lineage is current and was read as a reference for
phpBB 3.3 integration; no code was taken from it. The reason: participant-first suggestions, avatars and colours
in the list, and notification differences on edit already existed here and would have had to be added there.
Group and mass mentions were deliberately not taken over. Decided by Wolfsblvt.
