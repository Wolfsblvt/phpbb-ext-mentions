# Development

## Meaning

How to run the extension on a local test board, how to exercise it, and what has and has not been exercised so
far. The test board is throw-away; nothing here touches a real board.

## Test board

Pristine phpBB 3.3.19 on PHP 8.3 with MariaDB, defined in `tools/env/`. The image downloads the official package
and verifies its checksum. This checkout is mounted as `ext/wolfsblvt/mentions`, so an edit is live after a cache
purge. Needs Docker.

```sh
docker compose -f tools/env/compose.yml up -d --build
```

The first start installs an empty English board, which takes about a minute; `docker compose -f
tools/env/compose.yml logs board` shows `board: installed` when it is ready at `http://localhost:8337/`. The
administrator is `admin`; the password is the `BOARD_ADMIN_PASSWORD` default in `tools/env/compose.yml`, a
local-only value for a board bound to 127.0.0.1. Set `BOARD_PORT` for another port.

| Task | Command (prefix: `docker compose -f tools/env/compose.yml`) |
| --- | --- |
| Enable the extension | `exec -T -u www-data board php bin/phpbbcli.php extension:enable wolfsblvt/mentions` |
| After changing templates, services or language files | `exec -T -u www-data board php bin/phpbbcli.php cache:purge` |
| Run the exercise script | `exec -T -u www-data board php ext/wolfsblvt/mentions/tools/env/exercise.php` |
| SQL shell | `exec db mariadb -uphpbb -pphpbb-local phpbb` |
| Stop / throw away | `down` / `down -v` |

The installer enables every extension it finds, so the extension is usually enabled already. Run phpBB's command
line as `www-data`; as root it leaves cache files the web server cannot replace. From Git Bash on Windows, prefix
commands that contain container paths with `MSYS_NO_PATHCONV=1`.

For quick reply, switch it on under *ACP → General → Post settings* and in the forum's settings. For German texts
the board needs a German language pack.

## Package

`.gitattributes` marks everything a board does not need as `export-ignore`. An installable package is therefore
one command, and GitHub's ZIP downloads have the same content:

```sh
git archive --format=zip --prefix=wolfsblvt/mentions/ -o mentions.zip HEAD
```

The ZIP unpacks to `wolfsblvt/mentions/`, the folder that belongs under a board's `ext/`. It is not a release:
tagging and publishing are the owner's decisions.

## Exercise script

`tools/env/exercise.php` creates a handful of members and runs phpBB's own parser, renderer, `submit_post()`,
notification manager and the suggestion controller, printing `PASS` or `FAIL` per expectation. It leaves one post
in the moderation queue; approving it in the moderator panel must create a notification for `gina`. It can be run
repeatedly. It is a command-line script for the test board only.

## What has been exercised

On phpBB 3.3.19, PHP 8.3.37, MariaDB 10.11, prosilver, on 2026-12-09:

- **By the script:** all forms of writing a mention; names with spaces; no mention in code blocks, e-mail
  addresses, or for unknown and inactive members; forged attributes; emoji; the per-post limit; rendering with
  link, colour, alias and own-mention mark; notifications on new topic and reply; none for the author, for a
  member without read access, or for one who switched the notification off; none for a quoted mention; edit
  notifies only the newly mentioned member and removes the notification of a removed one; a moderator adding or
  removing a mention in another member's post changes no recipients; nothing while a post
  waits for approval; deletion removes the notification; reading the topic marks it read; suggestion order,
  permission check and guest refusal; a member denied `u_viewprofile` gets no members from outside a topic, with
  and without a topic id, but still the posters of a topic they can read (the script calls the controller behind
  the route, not the route over HTTP); after a rename, the text opened for editing carries the new name in every
  form and saves to the same member.
- **In a browser, as the administrator:** enabling, purging and re-enabling the extension; the suggestion list in
  quick reply and in the full editor, by keyboard and by mouse, at desktop width and at 375 px with a touch user
  agent; posting through quick reply (also at 375 px) and the resulting notifications; editing and quoting that post
  after a rename of a mentioned member, and saving the edit without a second notification; approving a queued post in the moderator
  panel and the resulting notification; the notification preference and the notification list; the settings page
  and saving it; German texts (with a stub German pack).
- **Also checked:** a post stored in phpBB 3.1 format with all three old forms, after `reparser:reparse`; a renamed
  member shows the new name in old posts; with the extension disabled, posts show the mention as plain text; every PHP file passes
  the syntax check of PHP 7.4.33.

Not exercised: a real phone or tablet, and a screen reader; e-mail delivery (the test board sends no mail);
styles other than prosilver; running on PHP below 8.3 and on databases other than MariaDB; boards with many
thousands of members; soft deletion and moving topics (phpBB keeps its own quote notification in both cases, and
so does this extension); private messages and signatures.
