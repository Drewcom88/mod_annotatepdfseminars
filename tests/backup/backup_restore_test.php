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

namespace mod_annotatepdfseminars\backup;

/**
 * Tests that an Activity's settings survive backup and restore.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \backup_annotatepdfseminars_activity_structure_step
 * @covers     \restore_annotatepdfseminars_activity_structure_step
 */
final class backup_restore_test extends \advanced_testcase {
    public function test_settings_are_restored(): void {
        global $DB, $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module(
            'annotatepdfseminars',
            ['course' => $course->id, 'name' => 'Week 3', 'timeclose' => 1800000000]
        );

        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $activity->cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $target = $this->getDataGenerator()->create_course();
        $rc = new \restore_controller(
            $backupid,
            $target->id,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $restored = $DB->get_record('annotatepdfseminars', ['course' => $target->id], '*', MUST_EXIST);
        $this->assertSame('Week 3', $restored->name);
        $this->assertEquals(1800000000, $restored->timeclose);
    }

    public function test_documents_and_their_pdfs_are_restored(): void {
        global $USER;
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
        ], __DIR__ . '/../fixtures/reading.pdf');
        $cm = get_fast_modinfo($course)->get_cm($activity->cmid);
        (new \mod_annotatepdfseminars\documents($cm))->add('Chapter four', $draftitemid);

        $target = $this->getDataGenerator()->create_course();
        $restoredcmid = $this->backup_and_restore($activity->cmid, $target->id);

        $restoredcm = get_fast_modinfo($target)->get_cm($restoredcmid);
        $restored = (new \mod_annotatepdfseminars\documents($restoredcm))->list();
        $this->assertCount(1, $restored);
        $this->assertSame('Chapter four', $restored[0]->title);
        $files = get_file_storage()->get_area_files(
            $restoredcm->context->id,
            'mod_annotatepdfseminars',
            \mod_annotatepdfseminars\documents::FILEAREA,
            $restored[0]->id,
            'id',
            false
        );
        $this->assertCount(1, $files);
        $this->assertSame(file_get_contents(__DIR__ . '/../fixtures/reading.pdf'), reset($files)->get_content());
    }

    /**
     * Back up one Activity and restore it into another course.
     *
     * @param int $cmid The Activity's course module id.
     * @param int $targetcourseid The course to restore into.
     * @return int The restored Activity's course module id.
     */
    private function backup_and_restore(int $cmid, int $targetcourseid): int {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id
        );
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $rc = new \restore_controller(
            $backupid,
            $targetcourseid,
            \backup::INTERACTIVE_NO,
            \backup::MODE_IMPORT,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING
        );
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $instances = get_fast_modinfo($targetcourseid)->get_instances_of('annotatepdfseminars');
        return (int) end($instances)->id;
    }
}
