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
            ['course' => $course->id, 'name' => 'Week 3', 'timeclose' => 1800000000, 'completionreplies' => 3]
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
        $this->assertEquals(3, $restored->completionreplies);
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
     * A course with a Seminar reading whose Document a Student has annotated.
     *
     * @return array The course module id and the Student.
     */
    private function annotated_activity(): array {
        global $DB;
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($activity->cmid);
        $document = $generator->get_plugin_generator('mod_annotatepdfseminars')->create_document(['cmid' => $cm->id]);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);
        (new \mod_annotatepdfseminars\annotations($cm, $document->id))->add_area(
            2,
            ['x' => 0.1, 'y' => 0.1, 'width' => 0.5, 'height' => 0.3],
            'Why here?'
        );
        $annotationid = $DB->get_field('annotatepdfseminars_annot', 'id', ['documentid' => $document->id]);
        $replies = new \mod_annotatepdfseminars\replies($cm, $annotationid);
        $replies->add('Which title?', $replies->add('Because of the title.'));
        $this->setAdminUser();
        return [$activity->cmid, $student];
    }

    public function test_annotations_are_restored_with_their_authors_when_user_data_is_included(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$cmid, $student] = $this->annotated_activity();

        $target = $this->getDataGenerator()->create_course();
        $restoredcmid = $this->backup_and_restore($cmid, $target->id, true);
        $restoredcm = get_fast_modinfo($target)->get_cm($restoredcmid);

        $document = (new \mod_annotatepdfseminars\documents($restoredcm))->list()[0];
        $annotations = $DB->get_records('annotatepdfseminars_annot', ['documentid' => $document->id]);
        $this->assertCount(1, $annotations);
        $annotation = reset($annotations);
        $this->assertEquals($student->id, $annotation->userid);
        $this->assertEquals(2, $annotation->page);
        $this->assertSame(\mod_annotatepdfseminars\annotations::AREA, $annotation->kind);
        $this->assertNull($annotation->quote);
        $this->assertSame('Why here?', $annotation->comment);
        $thread = (new \mod_annotatepdfseminars\replies($restoredcm, $annotation->id))->list();
        $this->assertSame([1, 2], array_column($thread, 'depth'));
        $this->assertSame($thread[0]->id, $thread[1]->parentid);
    }

    public function test_annotations_are_left_out_without_user_data(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$cmid] = $this->annotated_activity();

        $target = $this->getDataGenerator()->create_course();
        $restoredcmid = $this->backup_and_restore($cmid, $target->id, false);
        $restoredcm = get_fast_modinfo($target)->get_cm($restoredcmid);

        $document = (new \mod_annotatepdfseminars\documents($restoredcm))->list()[0];
        $this->assertFalse($DB->record_exists('annotatepdfseminars_annot', ['documentid' => $document->id]));
    }

    /**
     * Back up one Activity and restore it into another course.
     *
     * @param int $cmid The Activity's course module id.
     * @param int $targetcourseid The course to restore into.
     * @param bool $userdata Whether to include user data, such as Annotations.
     * @return int The restored Activity's course module id.
     */
    private function backup_and_restore(int $cmid, int $targetcourseid, bool $userdata = false): int {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
        require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');

        // A general backup is needed to include user data; keep its folder so it can be restored directly.
        $CFG->keeptempdirectoriesonbackup = true;
        $mode = $userdata ? \backup::MODE_GENERAL : \backup::MODE_IMPORT;
        $bc = new \backup_controller(
            \backup::TYPE_1ACTIVITY,
            $cmid,
            \backup::FORMAT_MOODLE,
            \backup::INTERACTIVE_NO,
            $mode,
            $USER->id
        );
        if ($userdata) {
            $bc->get_plan()->get_setting('users')->set_value(true);
        }
        $backupid = $bc->get_backupid();
        $bc->execute_plan();
        $bc->destroy();

        $rc = new \restore_controller(
            $backupid,
            $targetcourseid,
            \backup::INTERACTIVE_NO,
            $mode,
            $USER->id,
            \backup::TARGET_EXISTING_ADDING
        );
        if ($userdata) {
            $rc->get_plan()->get_setting('users')->set_value(true);
        }
        $rc->execute_precheck();
        $rc->execute_plan();
        $rc->destroy();

        $instances = get_fast_modinfo($targetcourseid)->get_instances_of('annotatepdfseminars');
        return (int) end($instances)->id;
    }

    public function test_placeholders_and_edits_survive_backup_and_restore(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$cmid, $student] = $this->annotated_activity();
        $cm = get_fast_modinfo(get_course($DB->get_field('course_modules', 'course', ['id' => $cmid])))->get_cm($cmid);
        $annotation = $DB->get_record_sql('SELECT a.* FROM {annotatepdfseminars_annot} a
            JOIN {annotatepdfseminars_document} d ON d.id = a.documentid WHERE d.activityid = ?', [$cm->instance]);
        $this->setUser($student);
        $replies = new \mod_annotatepdfseminars\replies($cm, $annotation->id);
        [$first, $second] = $replies->list();
        $replies->edit($second->id, 'Which title, exactly?');
        (new \mod_annotatepdfseminars\annotations($cm, $annotation->documentid))->delete($annotation->id);
        $replies->delete($first->id);
        $this->setAdminUser();

        $target = $this->getDataGenerator()->create_course();
        $restoredcmid = $this->backup_and_restore($cmid, $target->id, true);
        $restoredcm = get_fast_modinfo($target)->get_cm($restoredcmid);

        $document = (new \mod_annotatepdfseminars\documents($restoredcm))->list()[0];
        $listed = (new \mod_annotatepdfseminars\annotations($restoredcm, $document->id))->list();
        $this->assertCount(1, $listed);
        $this->assertTrue($listed[0]->isdeleted);
        $thread = (new \mod_annotatepdfseminars\replies($restoredcm, $listed[0]->id))->list();
        $this->assertSame([true, false], array_column($thread, 'isdeleted'));
        $this->assertTrue($thread[1]->isedited);
        $this->assertStringContainsString('Which title, exactly?', $thread[1]->commenthtml);
    }

    public function test_reactions_are_restored_with_user_data(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        [$cmid, $student] = $this->annotated_activity();
        $cm = get_fast_modinfo(get_course($DB->get_field('course_modules', 'course', ['id' => $cmid])))->get_cm($cmid);
        $annotation = $DB->get_record_sql('SELECT a.* FROM {annotatepdfseminars_annot} a
            JOIN {annotatepdfseminars_document} d ON d.id = a.documentid WHERE d.activityid = ?', [$cm->instance]);
        $firstreply = (new \mod_annotatepdfseminars\replies($cm, $annotation->id))->list()[0];
        $this->setUser($student);
        $reactions = new \mod_annotatepdfseminars\reactions($cm);
        $reactions->toggle('annotation', $annotation->id, 'heart');
        $reactions->toggle('reply', $firstreply->id, 'thinking');

        $target = $this->getDataGenerator()->create_course();
        $this->setAdminUser();
        $restoredcmid = $this->backup_and_restore($cmid, $target->id, true);
        $restoredcm = get_fast_modinfo($target)->get_cm($restoredcmid);
        $this->setUser($student);

        $document = (new \mod_annotatepdfseminars\documents($restoredcm))->list()[0];
        $restoredannotation = (new \mod_annotatepdfseminars\annotations($restoredcm, $document->id))->list()[0];
        $restoredreply = (new \mod_annotatepdfseminars\replies($restoredcm, $restoredannotation->id))->list()[0];
        $restoredreactions = new \mod_annotatepdfseminars\reactions($restoredcm);
        $annotationchips = $restoredreactions->chips('annotation', [$restoredannotation->id])[$restoredannotation->id];
        $replychips = $restoredreactions->chips('reply', [$restoredreply->id])[$restoredreply->id];
        $this->assertSame(['heart'], array_column($annotationchips, 'type'));
        $this->assertTrue($annotationchips[0]['reacted']);
        $this->assertSame(['thinking'], array_column($replychips, 'type'));
    }

    public function test_document_order_and_hiding_are_restored(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $activity = $this->getDataGenerator()->create_module('annotatepdfseminars', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($activity->cmid);
        $plugingenerator = $this->getDataGenerator()->get_plugin_generator('mod_annotatepdfseminars');
        $plugingenerator->create_document(['cmid' => $cm->id, 'title' => 'One']);
        $two = $plugingenerator->create_document(['cmid' => $cm->id, 'title' => 'Two']);
        $documents = new \mod_annotatepdfseminars\documents($cm);
        $documents->move($two->id, -1);
        $documents->set_hidden($two->id, true);

        $target = $this->getDataGenerator()->create_course();
        $restoredcmid = $this->backup_and_restore($activity->cmid, $target->id);
        $restored = (new \mod_annotatepdfseminars\documents(get_fast_modinfo($target)->get_cm($restoredcmid)))->list();

        $this->assertSame(['Two', 'One'], array_column($restored, 'title'));
        $this->assertEquals([1, 0], array_column($restored, 'hidden'));
    }
}
