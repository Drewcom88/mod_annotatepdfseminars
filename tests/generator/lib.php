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
}
