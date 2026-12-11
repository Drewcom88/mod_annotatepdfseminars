# Seminar reading (mod_annotatepdfseminars)

[![Moodle Plugin CI](https://github.com/Drewcom88/mod_annotatepdfseminars/actions/workflows/ci.yml/badge.svg)](https://github.com/Drewcom88/mod_annotatepdfseminars/actions/workflows/ci.yml)

A Moodle activity in which a teacher sets one or more PDF readings and students annotate them before a seminar, discussing passages with each other in the margin.

> **Status: early development.** Teachers can add PDF Documents; everyone can read them page by page, highlight passages or mark areas, comment on them, and reply to each other in threads. Authors can edit and delete their posts, and teachers can delete anyone's. Everyone can react with emoji, and people are notified when someone replies to them. Teachers can require a number of replies for completion. Teachers can rename, reorder, hide and (before anyone annotates them) delete Documents, and an optional closing date makes the activity read-only.

![Highlights and their comments beside a Document](docs/screenshots/highlights.png)

![A thread of replies under an annotation, and an area marked on the page](docs/screenshots/threads.png)

## Planned features

- The teacher uploads one or more PDFs (Documents). People open one at a time.
- Anyone in the activity, students and teachers alike, can highlight text or draw a box over part of a page. Each annotation needs a comment.
- Every annotation is visible to everyone, always under its author's name. Teachers' posts carry a "Teacher" badge.
- Replies nest into threads under each annotation, and anyone can react with the same eight emoji as [Forum Reactions](https://github.com/Drewcom88/moodle-local_postreactions).
- People are notified when someone replies to them.
- An optional closing date, after which the activity becomes read-only.
- Students mark it complete themselves by default. Teachers can instead require a number of replies.
- Not graded.

See [CONTEXT.md](CONTEXT.md) for the vocabulary used throughout, and [docs/adr](docs/adr) for design decisions.

## Requirements

Moodle 4.5 to 5.3.

## Installation

Install into `mod/annotatepdfseminars` (on Moodle 5.1 and later, `public/mod/annotatepdfseminars`), then visit *Site administration > Notifications*.

## License

GNU GPL v3 or later.
