# Changelog

## Meaning

What changed between versions of the extension, for board administrators.

## 2.0.0 (in development)

- Runs on phpBB 3.3 (PHP 7.4 to 8.3). phpBB 3.1 and 3.2 are no longer supported.
- No update from version 1.0: disable it and delete its data before installing this version. Posts are kept.
- Mentions are stored with the member's id and follow renames, also when an old post is edited. Posts from version 1.0 need phpBB's
  `reparser:reparse post_text` once.
- New suggestion list without third-party libraries: keyboard, mouse and touch; full editor and quick reply.
- Editing a post notifies only newly mentioned members, and only when the author edits.
- Suggestions of members outside the topic need the "Can view profiles" permission.
- Removed settings: `[mention]` BBCode switch, automatic closing of the BBCode, remote loading.

## 1.0.0 (2015-02-03)

- First version, for phpBB 3.1.
