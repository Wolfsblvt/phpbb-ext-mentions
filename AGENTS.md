# Working in this repository

## Meaning

Instructions for coding agents working on `wolfsblvt/mentions`, a phpBB 3.3 extension for mentioning members in
posts. Read this first; the product's purpose is in [docs/VISION.md](docs/VISION.md), the reasons behind its design
in [docs/DECISIONS.md](docs/DECISIONS.md), the code layout in [docs/PROJECT-MAP.md](docs/PROJECT-MAP.md).

## Boundaries

- This repository is **public**. No member data, credentials, or screenshots and details of a real board go into
  it. Screenshots come from the local test board with its made-up members.
- The extension never edits phpBB core and adds no frontend framework or bundled JavaScript library.
- Package name `wolfsblvt/mentions`, licence GPL-2.0-only. Keep the copyright header of the existing files.
- Tagging, releasing, and submitting to phpbb.com are the owner's decisions. The port is on `master` since 2026-12-09.
- `tools/` and `docs/` are for development and are not part of an installed extension.
  `tools/env/exercise.php` refuses to run outside the command line; keep it that way.

## Conventions

- PHP in phpBB's coding style: tabs, braces on their own line, `snake_case`. The code must run on PHP 7.4 to 8.3.
- Language files are UTF-8 without BOM. Every key exists in `language/en` and `language/de`; German addresses the
  reader informally ("du").
- JavaScript is plain ES5-compatible browser code without a build step.
- Commit subjects use a lower-case type prefix (`feat:`, `fix:`, `docs:` …).

## Verifying a change

Start the test board and run the exercise script as described in [docs/DEVELOPMENT.md](docs/DEVELOPMENT.md). The
script covers parsing, rendering, notifications and the suggestion endpoint through phpBB's own code. Changes to
the editor script or the styles need a look in a browser, including a phone-sized window. Purge the board's cache
after changing templates, services or language files.
