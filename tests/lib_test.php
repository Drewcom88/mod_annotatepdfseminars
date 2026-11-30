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
 * Tests for the Activity lifecycle callbacks in lib.php.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::annotatepdfseminars_add_instance
 * @covers     ::annotatepdfseminars_update_instance
 * @covers     ::annotatepdfseminars_delete_instance
 */
final class lib_test extends \advanced_testcase {
    public function test_add_update_and_delete_instance(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/mod/annotatepdfseminars/lib.php');
        $this->resetAfterTest();

        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module(
            'annotatepdfseminars',
            ['course' => $course->id, 'name' => 'Week 3', 'timeclose' => 1800000000]
        );

        $record = $DB->get_record('annotatepdfseminars', ['id' => $activity->id], '*', MUST_EXIST);
        $this->assertSame('Week 3', $record->name);
        $this->assertEquals(1800000000, $record->timeclose);
        $this->assertGreaterThan(0, $record->timecreated);

        $update = (object) ['instance' => $activity->id, 'name' => 'Week 3 (revised)', 'timeclose' => 0,
            'intro' => '', 'introformat' => FORMAT_HTML];
        $this->assertTrue(annotatepdfseminars_update_instance($update));
        $record = $DB->get_record('annotatepdfseminars', ['id' => $activity->id], '*', MUST_EXIST);
        $this->assertSame('Week 3 (revised)', $record->name);
        $this->assertEquals(0, $record->timeclose);

        $this->assertTrue(annotatepdfseminars_delete_instance($activity->id));
        $this->assertFalse($DB->record_exists('annotatepdfseminars', ['id' => $activity->id]));
        $this->assertFalse(annotatepdfseminars_delete_instance($activity->id));
    }

    public function test_deleting_an_activity_deletes_its_documents(): void {
        global $DB, $CFG, $USER;
        require_once($CFG->dirroot . '/mod/annotatepdfseminars/lib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('annotatepdfseminars', ['course' => $course->id]);
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'reading.pdf',
        ], __DIR__ . '/fixtures/reading.pdf');
        (new documents(get_fast_modinfo($course)->get_cm($activity->cmid)))->add('Chapter four', $draftitemid);

        annotatepdfseminars_delete_instance($activity->id);

        $this->assertFalse($DB->record_exists('annotatepdfseminars_document', ['activityid' => $activity->id]));
    }

    public function test_supports(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/annotatepdfseminars/lib.php');

        $this->assertTrue(annotatepdfseminars_supports(FEATURE_BACKUP_MOODLE2));
        $this->assertFalse(annotatepdfseminars_supports(FEATURE_GRADE_HAS_GRADE));
        $this->assertFalse(annotatepdfseminars_supports(FEATURE_GROUPS));
        $this->assertSame(MOD_PURPOSE_COLLABORATION, annotatepdfseminars_supports(FEATURE_MOD_PURPOSE));
    }
}
