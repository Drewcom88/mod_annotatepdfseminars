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

namespace mod_annotatepdfseminars;

/**
 * The Replies in one Annotation's thread: adding them and listing them.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class replies {
    /** @var string The table holding Replies. */
    public const TABLE = 'annotatepdfseminars_reply';

    /** @var \stdClass The Annotation. */
    private readonly \stdClass $annotation;

    /**
     * Work with the thread of one Annotation in an Activity.
     *
     * @param \cm_info $cm The Activity's course module.
     * @param int $annotationid The Annotation's id.
     * @throws \dml_missing_record_exception If the Activity has no such Annotation.
     */
    public function __construct(
        /** @var \cm_info The Activity's course module. */
        private readonly \cm_info $cm,
        int $annotationid,
    ) {
        global $DB;

        $this->annotation = $DB->get_record_sql(
            "SELECT a.*
               FROM {" . annotations::TABLE . "} a
               JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
              WHERE a.id = :id AND d.activityid = :activityid",
            ['id' => $annotationid, 'activityid' => $cm->instance],
            MUST_EXIST
        );
    }

    /**
     * Work with the thread that holds a given Reply.
     *
     * @param \cm_info $cm The Activity's course module.
     * @param int $replyid The Reply's id.
     * @return self
     * @throws \dml_missing_record_exception If the Activity has no such Reply.
     */
    public static function containing(\cm_info $cm, int $replyid): self {
        global $DB;

        $annotationid = $DB->get_field_sql(
            "SELECT r.annotationid
               FROM {" . self::TABLE . "} r
               JOIN {" . annotations::TABLE . "} a ON a.id = r.annotationid
               JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
              WHERE r.id = :id AND d.activityid = :activityid",
            ['id' => $replyid, 'activityid' => $cm->instance],
            MUST_EXIST
        );
        return new self($cm, (int) $annotationid);
    }

    /**
     * Add the current user's Reply to the Annotation, or to one of the Replies in its thread.
     *
     * @param string $comment The comment, as plain text.
     * @param int|null $parentid The Reply being responded to, or null to reply to the Annotation.
     * @return int The new Reply's id.
     */
    public function add(string $comment, ?int $parentid = null): int {
        global $DB, $USER;

        require_capability('mod/annotatepdfseminars:annotate', $this->cm->context);
        closing::require_open($this->cm);
        $comment = trim($comment);
        if ($comment === '') {
            throw new \moodle_exception('commentrequired', 'annotatepdfseminars');
        }
        $parentexists = $parentid === null
            ? !$this->annotation->deleted
            : $DB->record_exists(self::TABLE, ['id' => $parentid, 'annotationid' => $this->annotation->id, 'deleted' => 0]);
        if (!$parentexists) {
            throw new \invalid_parameter_exception('A Reply can only respond to a post in the same thread that is not deleted.');
        }

        $now = time();
        $id = $DB->insert_record(self::TABLE, (object) [
            'annotationid' => $this->annotation->id,
            'parentid' => $parentid,
            'userid' => $USER->id,
            'comment' => $comment,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        $this->log(event\reply_created::class, $id);
        $this->update_completion((int) $USER->id);
        $this->notify_author_of_parent($parentid, $comment);
        return $id;
    }

    /**
     * Change the comment on one of the current user's Replies.
     *
     * @param int $id The Reply's id.
     * @param string $comment The new comment, as plain text.
     * @throws \dml_missing_record_exception If the thread has no such Reply.
     */
    public function edit(int $id, string $comment): void {
        global $DB, $USER;

        require_capability('mod/annotatepdfseminars:annotate', $this->cm->context);
        $record = $DB->get_record(
            self::TABLE,
            ['id' => $id, 'annotationid' => $this->annotation->id, 'deleted' => 0],
            '*',
            MUST_EXIST
        );
        if ($record->userid != $USER->id) {
            throw new \moodle_exception('notyours', 'annotatepdfseminars');
        }
        closing::require_open($this->cm);
        $comment = trim($comment);
        if ($comment === '') {
            throw new \moodle_exception('commentrequired', 'annotatepdfseminars');
        }
        $now = time();
        $DB->update_record(self::TABLE, (object) ['id' => $id, 'comment' => $comment, 'timeedited' => $now,
            'timemodified' => $now]);
        $this->log(event\reply_updated::class, $id);
    }

    /**
     * Delete one of the thread's Replies: the current user's own, or anyone's with permission.
     *
     * A Reply with Replies beneath it is kept as a placeholder, without its author or content.
     *
     * @param int $id The Reply's id.
     * @throws \dml_missing_record_exception If the thread has no such Reply.
     */
    public function delete(int $id): void {
        global $DB, $USER;

        $record = $DB->get_record(
            self::TABLE,
            ['id' => $id, 'annotationid' => $this->annotation->id, 'deleted' => 0],
            '*',
            MUST_EXIST
        );
        if ($record->userid != $USER->id) {
            require_capability('mod/annotatepdfseminars:deleteany', $this->cm->context);
        } else {
            require_capability('mod/annotatepdfseminars:annotate', $this->cm->context);
        }
        closing::require_open_for_deleting($this->cm);
        self::delete_or_keep_as_placeholder($id);
        $this->log(event\reply_deleted::class, $id);
        $this->update_completion((int) $record->userid);
    }

    /**
     * Tell the author of the post just replied to, if someone else replied and they can still see the Activity.
     *
     * @param int|null $parentid The Reply responded to, or null for the Annotation.
     * @param string $comment The new Reply's comment.
     */
    private function notify_author_of_parent(?int $parentid, string $comment): void {
        global $DB, $USER;

        $recipientid = $parentid === null
            ? (int) $this->annotation->userid
            : (int) $DB->get_field(self::TABLE, 'userid', ['id' => $parentid]);
        if (
            !$recipientid || $recipientid == $USER->id
                || !has_capability('mod/annotatepdfseminars:view', $this->cm->context, $recipientid)
                || !\core_availability\info_module::is_user_visible($this->cm, $recipientid, false)
        ) {
            return;
        }

        $recipient = \core_user::get_user($recipientid, '*', MUST_EXIST);
        $document = $DB->get_record('annotatepdfseminars_document', ['id' => $this->annotation->documentid], '*', MUST_EXIST);
        $url = new \moodle_url('/mod/annotatepdfseminars/document.php', [
            'id' => $this->cm->id,
            'documentid' => $document->id,
            'annotationid' => $this->annotation->id,
        ]);
        $a = (object) [
            'replier' => fullname($USER),
            'document' => format_string($document->title, true, ['context' => $this->cm->context]),
            'reply' => $comment,
            'replyhtml' => annotations::comment_html($comment, $this->cm->context),
            'url' => $url->out(false),
        ];

        $message = new \core\message\message();
        $message->component = 'mod_annotatepdfseminars';
        $message->name = 'reply';
        $message->userfrom = $USER;
        $message->userto = $recipient;
        $message->subject = get_string(
            $parentid === null ? 'notifyreplysubjectannotation' : 'notifyreplysubjectreply',
            'annotatepdfseminars',
            $a
        );
        $message->fullmessage = get_string('notifyreplybody', 'annotatepdfseminars', $a);
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = get_string('notifyreplybodyhtml', 'annotatepdfseminars', $a);
        $message->smallmessage = get_string('notifyreplysmall', 'annotatepdfseminars', $a);
        $message->notification = 1;
        $message->contexturl = $url->out(false);
        $message->contexturlname = $a->document;
        $message->courseid = $this->cm->course;
        message_send($message);
    }

    /**
     * Recalculate someone's completion of the Activity, if it depends on their Replies.
     *
     * @param int $userid The person whose Replies changed.
     */
    private function update_completion(int $userid): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');

        if (empty($this->cm->customdata['customcompletionrules']['completionreplies'])) {
            return;
        }
        $completion = new \completion_info($this->cm->get_course());
        if ($completion->is_enabled($this->cm) == COMPLETION_TRACKING_AUTOMATIC) {
            $completion->update_state($this->cm, COMPLETION_UNKNOWN, $userid);
        }
    }

    /**
     * Log an event about one of the thread's Replies.
     *
     * @param string $eventclass The event's class.
     * @param int $id The Reply's id.
     */
    private function log(string $eventclass, int $id): void {
        $eventclass::create([
            'objectid' => $id,
            'context' => $this->cm->context,
            'other' => ['annotationid' => (int) $this->annotation->id, 'documentid' => (int) $this->annotation->documentid],
        ])->trigger();
    }

    /**
     * Remove a Reply, or blank it into a placeholder if Replies respond to it, then remove any placeholders above
     * it, up to and including its Annotation, that no longer have anything beneath them.
     *
     * @param int $id The Reply's id.
     */
    public static function delete_or_keep_as_placeholder(int $id): void {
        global $DB;

        $record = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
        $DB->delete_records(reactions::TABLE, ['posttype' => reactions::REPLY, 'postid' => $id]);
        if ($DB->record_exists(self::TABLE, ['parentid' => $id])) {
            $DB->update_record(self::TABLE, (object) ['id' => $id, 'userid' => 0, 'comment' => '', 'deleted' => 1,
                'timeedited' => 0, 'timemodified' => time()]);
            return;
        }
        $DB->delete_records(self::TABLE, ['id' => $id]);

        // Tidy up: a placeholder exists only for what is beneath it.
        $parentid = $record->parentid;
        while ($parentid) {
            $parent = $DB->get_record(self::TABLE, ['id' => $parentid], 'id, parentid, deleted', MUST_EXIST);
            if (!$parent->deleted || $DB->record_exists(self::TABLE, ['parentid' => $parent->id])) {
                return;
            }
            $DB->delete_records(self::TABLE, ['id' => $parent->id]);
            $parentid = $parent->parentid;
        }
        if (!$DB->record_exists(self::TABLE, ['annotationid' => $record->annotationid])) {
            $DB->delete_records(annotations::TABLE, ['id' => $record->annotationid, 'deleted' => 1]);
        }
    }

    /**
     * List the thread as the current user sees it: each Reply followed by the Replies to it, oldest first.
     *
     * @return \stdClass[] Each with id, parentid, depth (1 for a Reply to the Annotation), author, isown, isteacher,
     *     isedited, isdeleted and commenthtml. A deleted Reply kept for those beneath it has no author or comment.
     */
    public function list(): array {
        global $DB, $USER;

        $userfields = \core_user\fields::for_name()->get_sql('u');
        $records = $DB->get_records_sql(
            "SELECT r.*{$userfields->selects}
               FROM {" . self::TABLE . "} r
          LEFT JOIN {user} u ON u.id = r.userid
              WHERE r.annotationid = :annotationid
           ORDER BY r.id",
            ['annotationid' => $this->annotation->id] + $userfields->params
        );
        $teachers = get_users_by_capability($this->cm->context, 'mod/annotatepdfseminars:showasteacher', 'u.id');

        $children = [];
        foreach ($records as $record) {
            $children[(int) $record->parentid][] = $record;
        }
        $thread = [];
        $walk = function (int $parentid, int $depth) use (&$walk, &$thread, $children, $teachers, $USER): void {
            foreach ($children[$parentid] ?? [] as $record) {
                $thread[] = (object) [
                    'id' => (int) $record->id,
                    'parentid' => $record->parentid === null ? null : (int) $record->parentid,
                    'depth' => $depth,
                    'author' => $record->deleted ? '' : fullname($record),
                    'isown' => !$record->deleted && $record->userid == $USER->id,
                    'isteacher' => !$record->deleted && isset($teachers[$record->userid]),
                    'isedited' => !$record->deleted && $record->timeedited > 0,
                    'isdeleted' => (bool) $record->deleted,
                    'comment' => $record->deleted ? '' : $record->comment,
                    'commenthtml' => $record->deleted ? '' : annotations::comment_html($record->comment, $this->cm->context),
                ];
                $walk((int) $record->id, $depth + 1);
            }
        };
        $walk(0, 1);
        return $thread;
    }
}
