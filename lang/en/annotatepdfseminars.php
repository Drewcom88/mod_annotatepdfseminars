<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['activityclosed'] = 'This Seminar reading closed on {$a}, so annotations, replies and reactions can no longer be added or changed.';
$string['adddocument'] = 'Add a Document';
$string['addreaction'] = 'Add reaction';
$string['annotate'] = 'Annotate';
$string['annotatepdfseminars:addinstance'] = 'Add a new Seminar reading';
$string['annotatepdfseminars:annotate'] = 'Write annotations';
$string['annotatepdfseminars:deleteany'] = 'Delete anyone\'s annotations and replies';
$string['annotatepdfseminars:managedocuments'] = 'Add and manage Documents';
$string['annotatepdfseminars:showasteacher'] = 'Show annotations and replies with a Teacher badge';
$string['annotatepdfseminars:view'] = 'View Seminar reading';
$string['annotatepdfseminars:viewreactors'] = 'See who reacted to annotations and replies';
$string['annotationdeleted'] = 'This annotation was deleted.';
$string['annotations'] = 'Annotations';
$string['area'] = 'Area';
$string['areadrafthelp'] = 'Area to mark. Use the arrow keys to move it, Shift and the arrow keys to resize it, Enter to comment on it and Escape to cancel.';
$string['areadraftposition'] = 'Left {$a->left}%, top {$a->top}%, width {$a->width}%, height {$a->height}%.';
$string['areaonpage'] = 'Area on page {$a}';
$string['backto'] = 'Back to {$a}';
$string['chiplabel'] = '{$a->reaction}: {$a->count}';
$string['closed'] = 'This Seminar reading closed on {$a}. Annotations can still be read but no longer added or changed.';
$string['closeson'] = 'Annotations close on {$a}.';
$string['comment'] = 'Comment';
$string['commentrequired'] = 'Write a comment to go with your mark.';
$string['completiondetail:replies'] = 'Write replies: {$a}';
$string['completionreplies'] = 'Replies required';
$string['completionrepliesenabled'] = 'Students must write replies';
$string['currentpage'] = 'Current page';
$string['deleteannotation'] = 'Delete annotation';
$string['deleteannotationconfirm'] = 'Delete this annotation? If others have replied, their replies stay beneath a note that it was deleted.';
$string['deletedocument'] = 'Delete Document';
$string['deletedocumentconfirm'] = 'Delete {$a}? This cannot be undone.';
$string['deletereply'] = 'Delete reply';
$string['deletereplyconfirm'] = 'Delete this reply? If others have replied to it, their replies stay beneath a note that it was deleted.';
$string['documentadded'] = 'Added "{$a}".';
$string['documentcouldnotload'] = 'This Document could not be shown.';
$string['documentdeleted'] = 'Deleted "{$a}".';
$string['documenthasannotations'] = 'This Document has annotations, so it can\'t be deleted. Hide it instead.';
$string['documentmissing'] = 'This Document\'s PDF is missing.';
$string['documentpdf'] = 'PDF';
$string['documents'] = 'Documents';
$string['documentsaved'] = 'Document saved.';
$string['documenttitle'] = 'Title';
$string['documenttitle_help'] = 'The name people see in the list of Documents. Leave it empty to use the PDF\'s file name.';
$string['editcomment'] = 'Edit your comment';
$string['editdocument'] = 'Edit Document';
$string['edited'] = 'edited';
$string['eventannotationcreated'] = 'Annotation created';
$string['eventannotationdeleted'] = 'Annotation deleted';
$string['eventannotationupdated'] = 'Annotation edited';
$string['eventdocumentdeleted'] = 'Document deleted';
$string['eventreactionadded'] = 'Reaction added';
$string['eventreactionremoved'] = 'Reaction removed';
$string['eventreplycreated'] = 'Reply created';
$string['eventreplydeleted'] = 'Reply deleted';
$string['eventreplyupdated'] = 'Reply edited';
$string['hiddenfromstudents'] = 'Hidden from students';
$string['loading'] = 'Loading…';
$string['markarea'] = 'Mark an area';
$string['messageprovider:reply'] = 'Replies to your annotations and replies';
$string['modulename'] = 'Seminar reading';
$string['modulename_help'] = 'A Seminar reading lets the teacher share one or more PDF readings for students to annotate before a seminar. Everyone can highlight passages or mark areas of a page, comment on them, reply to each other and react with emoji.';
$string['modulenameplural'] = 'Seminar readings';
$string['movedown'] = 'Move down';
$string['moveup'] = 'Move up';
$string['namesand'] = '{$a->list} and {$a->last}';
$string['namesandothers'] = '{$a->list} and {$a->count} others';
$string['newestfirst'] = 'Newest first';
$string['nextpage'] = 'Next page';
$string['noactivities'] = 'There are no Seminar readings in this course.';
$string['noannotations'] = 'No one has annotated this Document yet.';
$string['nodocuments'] = 'There are no Documents yet.';
$string['notapdf'] = 'Only PDF files can be added as Documents.';
$string['notifyreplybody'] = '{$a->replier} wrote:

{$a->reply}

See the discussion: {$a->url}';
$string['notifyreplybodyhtml'] = '<p>{$a->replier} wrote:</p>{$a->replyhtml}<p><a href="{$a->url}">See the discussion</a></p>';
$string['notifyreplysmall'] = '{$a->replier} replied: {$a->reply}';
$string['notifyreplysubjectannotation'] = '{$a->replier} replied to your annotation on {$a->document}';
$string['notifyreplysubjectreply'] = '{$a->replier} replied to your reply on {$a->document}';
$string['notyours'] = 'Only its author can edit this.';
$string['pagenavigation'] = 'Page navigation';
$string['pagex'] = 'Page {$a}';
$string['pagexofy'] = 'Page {$a->page} of {$a->pages}';
$string['pdflocked'] = 'This Document has annotations, so its PDF can\'t be replaced. Add a new Document and hide this one instead.';
$string['pluginadministration'] = 'Seminar reading administration';
$string['pluginname'] = 'Seminar reading';
$string['postreply'] = 'Post reply';
$string['previouspage'] = 'Previous page';
$string['privacy:annotations'] = 'Annotations';
$string['privacy:metadata:annot'] = 'The Annotations people write on Documents.';
$string['privacy:metadata:annot:comment'] = 'The comment written with the Annotation.';
$string['privacy:metadata:annot:page'] = 'The page the Annotation marks.';
$string['privacy:metadata:annot:quote'] = 'The text the Annotation highlights.';
$string['privacy:metadata:annot:timecreated'] = 'When the Annotation was written.';
$string['privacy:metadata:annot:timemodified'] = 'When the Annotation was last changed.';
$string['privacy:metadata:annot:userid'] = 'The person who wrote the Annotation.';
$string['privacy:metadata:core_message'] = 'People are sent notifications when someone replies to their annotations and replies.';
$string['privacy:metadata:react'] = 'The Reactions people add to Annotations and Replies.';
$string['privacy:metadata:react:reaction'] = 'The Reaction type chosen.';
$string['privacy:metadata:react:timecreated'] = 'When the Reaction was added.';
$string['privacy:metadata:react:userid'] = 'The person who reacted.';
$string['privacy:metadata:reply'] = 'The Replies people write to Annotations and to each other.';
$string['privacy:metadata:reply:comment'] = 'The comment written in the Reply.';
$string['privacy:metadata:reply:timecreated'] = 'When the Reply was written.';
$string['privacy:metadata:reply:timemodified'] = 'When the Reply was last changed.';
$string['privacy:metadata:reply:userid'] = 'The person who wrote the Reply.';
$string['privacy:reactions'] = 'Reactions';
$string['privacy:replies'] = 'Replies';
$string['reaction:heart'] = 'Heart';
$string['reaction:smile'] = 'Smile';
$string['reaction:student'] = 'Student';
$string['reaction:thinking'] = 'Thinking';
$string['reaction:thumbsdown'] = 'Thumbs down';
$string['reaction:thumbsup'] = 'Thumbs up';
$string['reaction:tick'] = 'Tick';
$string['reaction:womanstudent'] = 'Woman student';
$string['reactionadded'] = '{$a->reaction} reaction added. {$a->count} in total.';
$string['reactionremoved'] = '{$a->reaction} reaction removed. {$a->count} in total.';
$string['reactions'] = 'Reactions';
$string['replacepdf'] = 'Replace the PDF';
$string['replacepdf_help'] = 'Upload a new PDF to replace this Document\'s current one. This is possible only until someone annotates the Document.';
$string['reply'] = 'Reply';
$string['replydeleted'] = 'This reply was deleted.';
$string['replyingto'] = 'replying to {$a}';
$string['saveannotation'] = 'Save annotation';
$string['showonpage'] = 'Show on page {$a}';
$string['teacherbadge'] = 'Teacher';
$string['timeclose'] = 'Annotations close on';
$string['timeclose_help'] = 'After this date everyone can still read the annotations, replies and reactions, but no one can add, edit or delete them. Leave it disabled to keep the Seminar reading open.';
$string['tooltipcount'] = '{$a->reaction} ({$a->count})';
$string['tooltipnames'] = '{$a->reaction} ({$a->count}): {$a->names}';
$string['you'] = 'You';
$string['yourreply'] = 'Your reply';
