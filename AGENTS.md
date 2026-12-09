# Working in this repository

## Meaning

Instructions for coding agents working on `wolfsblvt/mentions`, a phpBB 3.3 extension for mentioning members in
posts. This file holds the rules, the branch contract and the commands of this repository. The product's purpose
is in [docs/VISION.md](docs/VISION.md), how the parts work together in
[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), the reasons in [docs/DECISIONS.md](docs/DECISIONS.md), the file
layout in [docs/PROJECT-MAP.md](docs/PROJECT-MAP.md).

## Boundaries

- This repository is **public**. No member data, credentials, or screenshots and details of a real board go into
  it. Screenshots come from the local test board with its made-up members.
- The extension never edits phpBB core and adds no frontend framework or bundled JavaScript library.
- Package name `wolfsblvt/mentions`, licence GPL-2.0-only in `license.txt` (phpBB expects that file name). Keep
  the copyright header of the existing files.
- Tagging, releasing, and submitting to phpbb.com are the owner's decisions.
- `tools/`, `docs/` and `.github/` are for development and are not part of an installed extension; a new
  development-only path at the root also gets an `export-ignore` line in `.gitattributes`.
  `tools/env/exercise.php` refuses to run outside the command line; keep it that way.

## Branches

```text
main:
  maintainer integration: direct allowed
  external contributions: PR required
  required pre-integration evidence: none
  required approval/review: none
  resolved conversations: no
  automatic CI: none
  automatic retained branch effects: none
  other pre-update evidence: none
```

`main` is the only durable branch and GitHub's default. Its ruleset refuses deletion, force pushes and merge
commits. Why this posture, and when it changes, is in [docs/DECISIONS.md](docs/DECISIONS.md).

## Commands

All through the local test board (needs Docker); the full guide is [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md).

| Task | Command |
| --- | --- |
| Start the board | `docker compose -f tools/env/compose.yml up -d --build` |
| Verify | `docker compose -f tools/env/compose.yml exec -T -u www-data board php ext/wolfsblvt/mentions/tools/env/exercise.php` |
| Purge the cache | `docker compose -f tools/env/compose.yml exec -T -u www-data board php bin/phpbbcli.php cache:purge` |
| Build a package | `git archive --format=zip --prefix=wolfsblvt/mentions/ -o mentions.zip HEAD` |

The verify command prints `PASS` or `FAIL` per expectation and ends with `All passed`. It covers parsing,
rendering, notifications and the suggestion endpoint through phpBB's own code. Changes to the editor script or the
styles also need a look in a browser, including a phone-sized window. Purge the cache after changing templates,
services or language files. The board is bound to 127.0.0.1 and throw-away; nothing here reaches a real board.

## Conventions

- PHP in phpBB's coding style: tabs, braces on their own line, `snake_case`. The code must run on PHP 7.4 to 8.3.
- Language files are UTF-8 without BOM. Every key exists in `language/en` and `language/de`; German addresses the
  reader informally ("du"). Other languages come from contributors and follow `language/en`.
- JavaScript is plain ES5-compatible browser code without a build step.
- Commit subjects and pull request titles use a lower-case type prefix (`feat:`, `fix:`, `docs:` …).
- Issue and pull request labels follow the owner's label language; which ones exist here and what they mean is in
  [CONTRIBUTING.md](CONTRIBUTING.md#labels). Labels are applied by hand; no automation manages them.
