# Changelog

## 0.1.0 (unreleased)

- Seminar reading activity, with a name, a description and an optional closing date. After the closing date the activity is read-only: no one adds, edits or reacts, and only teachers can still delete posts.
- New activities are completed manually by default; teachers can instead require a number of Replies (2 offered), which counts only Replies that still stand.
- Teachers add PDF Documents to an activity; everyone sees the list and reads a Document page by page in the browser (PDF.js 3.11, with script evaluation disabled).
- Teachers rename, reorder (Move up / Move down) and hide Documents; hidden Documents, their PDFs and annotations are kept from students. A Document's PDF can be replaced, and the Document deleted (after confirming), only until someone annotates it.
- Anyone in the activity highlights a passage and comments on it; everyone sees the marks and a sidebar of Annotations under their authors' names, with a Teacher badge for teachers (new `annotate` and `showasteacher` capabilities).
- Anyone can also mark an Area: a box drawn on a page with the mouse, or moved and resized with the keyboard, for figures, tables and scanned pages.
- The sidebar lists Annotations by page in reading order and follows the page being read; a switch lists the newest first, and each entry can turn to its page and point out its mark.
- Anyone can reply to an Annotation or to a Reply; threads nest without limit, indenting up to three levels, and teachers' replies carry the Teacher badge.
- Authors edit their comments (shown as edited) and delete their own posts, after confirming; teachers can delete anyone's (new `deleteany` capability). A deleted post with replies leaves a placeholder so the replies stay, and placeholders go once nothing is left beneath them.
- Anyone can react to Annotations and Replies with the same eight emoji as Forum Reactions: a + button opens the Picker, Chips show counts and the viewer's own Reactions, and hovering or focusing a Chip says who reacted (new `viewreactors` capability). Fully keyboard operable.
- People are notified (on the web and by email by default) when someone replies to their Annotation or Reply; the notification leads to the Document opened at that Annotation, and can be turned off in notification preferences.
- Annotations, Replies and Reactions are covered by the Privacy API, logged as events, and included in backups with user data.
- Backup and restore, and view events.
- Supports Moodle 4.5 to 5.3.
