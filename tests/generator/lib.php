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
 * Test data generator for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class mod_annotatepdfseminars_generator extends testing_module_generator {
    /**
     * Create a Seminar reading Activity.
     *
     * @param array|stdClass|null $record Activity settings; course is required.
     * @param array|null $options Course module options.
     * @return stdClass The Activity record, including cmid.
     */
    public function create_instance($record = null, ?array $options = null) {
        $record = (object) (array) $record;
        $record->timeclose = $record->timeclose ?? 0;
        return parent::create_instance($record, (array) $options);
    }

    /**
     * Create a Document from the test PDF, as an admin would upload it.
     *
     * @param array|stdClass $record Must contain cmid; may contain title.
     * @return stdClass The Document.
     */
    public function create_document($record): stdClass {
        global $CFG, $USER;

        $record = (array) $record;
        $previoususer = $USER;
        $this->set_user(get_admin());
        try {
            $draftitemid = file_get_unused_draft_itemid();
            get_file_storage()->create_file_from_pathname([
                'contextid' => context_user::instance($USER->id)->id,
                'component' => 'user',
                'filearea' => 'draft',
                'itemid' => $draftitemid,
                'filepath' => '/',
                'filename' => 'reading.pdf',
            ], $CFG->dirroot . '/mod/annotatepdfseminars/tests/fixtures/reading.pdf');
            [$course, $cm] = get_course_and_cm_from_cmid($record['cmid'], 'annotatepdfseminars');
            return (new \mod_annotatepdfseminars\documents($cm))->add($record['title'] ?? '', $draftitemid);
        } finally {
            $this->set_user($previoususer);
        }
    }

    /**
     * Create an Annotation as a given person: an Area unless a quote is given.
     *
     * @param array|stdClass $record Must contain documentid, userid and comment; may contain page, quote, x, y,
     *     width and height (fractions of the page).
     * @return int The Annotation's id.
     */
    public function create_annotation($record): int {
        global $DB, $USER;

        $record = (array) $record + ['page' => 1, 'quote' => '', 'x' => 0.1, 'y' => 0.1, 'width' => 0.3, 'height' => 0.1];
        $activityid = $DB->get_field('annotatepdfseminars_document', 'activityid', ['id' => $record['documentid']], MUST_EXIST);
        [$course, $cm] = get_course_and_cm_from_instance($activityid, 'annotatepdfseminars');
        $box = ['x' => (float) $record['x'], 'y' => (float) $record['y'],
            'width' => (float) $record['width'], 'height' => (float) $record['height']];

        $previoususer = $USER;
        $this->set_user(core_user::get_user($record['userid'], '*', MUST_EXIST));
        $reopen = $this->reopen($cm);
        try {
            $annotations = new \mod_annotatepdfseminars\annotations($cm, $record['documentid']);
            return $record['quote'] === ''
                ? $annotations->add_area((int) $record['page'], $box, $record['comment'])
                : $annotations->add_highlight((int) $record['page'], [$box], $record['quote'], $record['comment']);
        } finally {
            $this->set_user($previoususer);
            $reopen();
        }
    }

    /**
     * Create a Reply as a given person.
     *
     * @param array|stdClass $record Must contain annotationid, userid and comment; may contain parentid.
     * @return int The Reply's id.
     */
    public function create_reply($record): int {
        global $DB, $USER;

        $record = (array) $record + ['parentid' => null];
        $activityid = $DB->get_field_sql(
            'SELECT d.activityid FROM {annotatepdfseminars_annot} a
               JOIN {annotatepdfseminars_document} d ON d.id = a.documentid WHERE a.id = ?',
            [$record['annotationid']],
            MUST_EXIST
        );
        [$course, $cm] = get_course_and_cm_from_instance($activityid, 'annotatepdfseminars');

        $previoususer = $USER;
        $this->set_user(core_user::get_user($record['userid'], '*', MUST_EXIST));
        $reopen = $this->reopen($cm);
        try {
            return (new \mod_annotatepdfseminars\replies($cm, $record['annotationid']))
                ->add($record['comment'], $record['parentid'] ?: null);
        } finally {
            $this->set_user($previoususer);
            $reopen();
        }
    }

    /**
     * Add a Reaction to an Annotation as a given person.
     *
     * @param array|stdClass $record Must contain annotationid, userid and reaction (a Reaction type key).
     * @return bool True, as the Reaction was added.
     */
    public function create_reaction($record): bool {
        global $DB, $USER;

        $record = (array) $record;
        $activityid = $DB->get_field_sql(
            'SELECT d.activityid FROM {annotatepdfseminars_annot} a
               JOIN {annotatepdfseminars_document} d ON d.id = a.documentid WHERE a.id = ?',
            [$record['annotationid']],
            MUST_EXIST
        );
        [$course, $cm] = get_course_and_cm_from_instance($activityid, 'annotatepdfseminars');

        $previoususer = $USER;
        $this->set_user(core_user::get_user($record['userid'], '*', MUST_EXIST));
        $reopen = $this->reopen($cm);
        try {
            $reactions = new \mod_annotatepdfseminars\reactions($cm);
            return $reactions->toggle('annotation', $record['annotationid'], $record['reaction']);
        } finally {
            $this->set_user($previoususer);
            $reopen();
        }
    }

    /**
     * Lift an Activity's Closing date while test data is written, as if it had been written before the close.
     *
     * @param cm_info $cm The Activity's course module.
     * @return callable Restores the Closing date.
     */
    private function reopen(cm_info $cm): callable {
        global $DB;

        $timeclose = $DB->get_field('annotatepdfseminars', 'timeclose', ['id' => $cm->instance]);
        $DB->set_field('annotatepdfseminars', 'timeclose', 0, ['id' => $cm->instance]);
        return fn() => $DB->set_field('annotatepdfseminars', 'timeclose', $timeclose, ['id' => $cm->instance]);
    }
}
