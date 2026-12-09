# Contributing

## Meaning

How to report a problem with the @Mention System, propose a change, add a translation or send a fix, and what
to expect in return. It covers what is welcome, how to try a change on the local test board, what a pull request
should come with, and how the labels on issues and pull requests read. The project has one maintainer who works
on it in spare time; nothing here promises a response time.

## What is welcome

- **Bug reports.** Use the bug form in the [issue tracker](https://github.com/Wolfsblvt/phpbb-ext-mentions/issues/new/choose).
  The versions of phpBB and PHP and the steps that lead to the problem matter most.
- **Translations.** English and German are maintained here. Any other language is welcome as a pull request; see
  [Translations](#translations).
- **Fixes.** A pull request that fixes a reported or clearly described problem.
- **Ideas.** For a new feature, an issue before the code saves work on both sides. The extension leaves some
  things out on purpose, for example group mentions; [docs/VISION.md](docs/VISION.md) says which and why.

Security problems do not belong in a public issue. [SECURITY.md](SECURITY.md) has the private route.

Questions about phpBB itself are better asked in [phpBB's support forum](https://www.phpbb.com/support/).

## Trying a change

The repository brings its own throw-away phpBB 3.3 board in Docker. [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md)
has the details; the short version:

```sh
docker compose -f tools/env/compose.yml up -d --build
docker compose -f tools/env/compose.yml exec -T -u www-data board php ext/wolfsblvt/mentions/tools/env/exercise.php
```

The second command runs the exercise script, which checks parsing, rendering, notifications and suggestions
through phpBB's own code and ends with `All passed`. There is no automated test run on GitHub, so this is the
check a change has to pass. A change to the editor script or the stylesheet also needs a look in a browser, at
desktop width and at phone width.

## Pull requests

- Open the pull request against `main`. Keep it to one subject.
- Give it a title with a type prefix that says what changes, for example `fix: keep the list open while typing a
  space`. An accepted pull request is usually squashed into one commit that carries this title.
- Say what you ran and looked at. "Exercise script passes; checked the list in Firefox at 375 px" is enough.
- When the behaviour changes, add an expectation to `tools/env/exercise.php` where the script can reach it, and
  update the README or the page under `docs/` that describes it.
- `main` has a linear history. To bring your branch up to date, rebase it (`git pull --rebase`); do not merge
  `main` into it.

Code conventions: PHP in phpBB's coding style (tabs, braces on their own line, `snake_case`), running on PHP 7.4
to 8.3. JavaScript is plain browser code without a build step and without libraries. Every language key exists
in `language/en` and `language/de`.

By sending a pull request you agree that your contribution is published under the project's licence,
[GPL-2.0-only](license.txt). There is no contributor agreement to sign.

## Translations

Copy the folder `language/en` to `language/<code>`, where `<code>` is phpBB's code for the language (`fr`, `nl`,
`es`, …), and translate the texts in its three files:

| File | Contains |
| --- | --- |
| `mentions.php` | Texts members see: the notification and the suggestion list |
| `info_acp_mentions.php` | The settings page in the administration panel |
| `email/mention.txt` | The notification e-mail; keep the `{PLACEHOLDERS}` as they are |

Save the files as UTF-8 without a byte order mark. The maintainer reads English and German; a translation into
another language is accepted on its author's word, so a second speaker who has looked at it is a real help.

## Labels

Labels say at a glance what an issue or pull request is about. They are set by the maintainer; none of them is a
promise or a priority.

| Label | Meaning |
| --- | --- |
| 🏷️ Bug, 🏷️ Feature, 🏷️ Improvement, 🏷️ Refactor, 🏷️ Documentation, 🏷️ Tests, 🏷️ Maintenance, 🏷️ Question | What kind of thing it is |
| 🧩 Suggestions, 🧩 Parsing, 🧩 Notifications, 🧩 Localization | Which part of the extension it concerns |
| 🧭 Needs Information, 🧭 Needs Reproduction, 🧭 Needs Testing, 🧭 Needs Explanation | What is missing before it can move on; removed once supplied |
| ⏳ Awaiting Response | A question was asked and waits for an answer |

Each label's description on GitHub says when it applies. Labels without an emoji (`enhancement`, `to check`,
`wontfix` and others) are from 2015 and remain on the old issues; they are no longer applied.
