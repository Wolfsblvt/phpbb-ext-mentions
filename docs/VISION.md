# Vision

## Meaning

What the @Mention System is for and where its edges are. Decisions about features are measured against this page.

## Purpose

In a forum conversation, people talk to each other across posts and days. A mention is the small gesture that says
"this is for you": the writer types `@` and a name, and the other member finds out, without the writer leaving the
post or the reader watching every topic.

The extension makes that gesture feel native to phpBB:

- **Writing is effortless.** The right name is usually one of the people already in the conversation, so they are
  offered first. Keyboard, mouse and touch all work, in the full editor and in quick reply.
- **Being mentioned is a normal phpBB notification.** It lives in the notification menu and the member's own
  preferences, obeys forum permissions and moderation, and never tells a member about something they cannot read.
- **A mention means a person, not a string.** It keeps pointing at the same member after a rename and shows who
  that member is today.
- **It stays quiet.** One notification per post and member. Editing, quoting and previewing do not ping again.

## What it leaves out

- Mentioning groups or "everyone". Broadcasts are a different feature with different risks.
- A rich-text editor. The post editor stays phpBB's textarea.
- Its own notification channel, inbox, or digest. phpBB's notification system is the one place.
- Mention notifications for private messages and signatures. Mentions display there; they notify only in posts.

## Who it is for

Boards on phpBB 3.3 that want mentions as part of everyday posting. It was written for its author's own board and is
published for any board. phpBB 4 brings mentions of its own; this extension does not try to outlive that.
