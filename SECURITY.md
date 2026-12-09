# Security

## Meaning

How to report a security problem in the @Mention System privately, which versions receive fixes, and what a
report should contain. The extension adds an endpoint that returns member names and it decides who is notified
about a post, so a flaw can expose who is on a board or mislead its members. Such reports should not start as
public issues.

## Reporting a problem

Use GitHub's private vulnerability reporting:
**[Report a vulnerability](https://github.com/Wolfsblvt/phpbb-ext-mentions/security/advisories/new)**.
The report is visible only to you and the maintainer.

Please include:

- the version or commit of the extension, and the versions of phpBB and PHP;
- what an attacker can do, and which account or permission they need for it;
- the steps or the request that show it.

Leave out real member names, e-mail addresses and anything else from a live board; a description or data from a
test board is enough.

The project has one maintainer working in spare time. There is no guaranteed response time and no bounty. Fixes
land on `main`.

## Supported versions

| Version | Fixes |
| --- | --- |
| `main` (2.0 in development, phpBB 3.3) | Yes |
| 1.0 (phpBB 3.1, 2015) | No |

## Scope

In scope is the code in this repository. A problem in phpBB itself belongs to
[phpBB's security tracker](https://tracker.phpbb.com/projects/SECURITY/summary).
