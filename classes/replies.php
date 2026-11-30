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
     * Add the current user's Reply to the Annotation, or to one of the Replies in its thread.
     *
     * @param string $comment The comment, as plain text.
     * @param int|null $parentid The Reply being responded to, or null to reply to the Annotation.
     * @return int The new Reply's id.
     */
    public function add(string $comment, ?int $parentid = null): int {
        global $DB, $USER;

        require_capability('mod/annotatepdfseminars:annotate', $this->cm->context);
        $comment = trim($comment);
        if ($comment === '') {
            throw new \moodle_exception('commentrequired', 'annotatepdfseminars');
        }
        if ($parentid !== null && !$DB->record_exists(self::TABLE, ['id' => $parentid, 'annotationid' => $this->annotation->id])) {
            throw new \invalid_parameter_exception('A Reply can only respond to a Reply in the same thread.');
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
        event\reply_created::create([
            'objectid' => $id,
            'context' => $this->cm->context,
            'other' => ['annotationid' => (int) $this->annotation->id, 'documentid' => (int) $this->annotation->documentid],
        ])->trigger();
        return $id;
    }

    /**
     * List the thread as the current user sees it: each Reply followed by the Replies to it, oldest first.
     *
     * @return \stdClass[] Each with id, parentid, depth (1 for a Reply to the Annotation), author, isown, isteacher
     *     and commenthtml.
     */
    public function list(): array {
        global $DB, $USER;

        $userfields = \core_user\fields::for_name()->get_sql('u');
        $records = $DB->get_records_sql(
            "SELECT r.*{$userfields->selects}
               FROM {" . self::TABLE . "} r
               JOIN {user} u ON u.id = r.userid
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
                    'author' => fullname($record),
                    'isown' => $record->userid == $USER->id,
                    'isteacher' => isset($teachers[$record->userid]),
                    'commenthtml' => annotations::comment_html($record->comment, $this->cm->context),
                ];
                $walk((int) $record->id, $depth + 1);
            }
        };
        $walk(0, 1);
        return $thread;
    }
}
