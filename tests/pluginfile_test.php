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
 * Tests for serving a Document's PDF.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::annotatepdfseminars_pluginfile
 */
final class pluginfile_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \cm_info The Activity's course module. */
    private \cm_info $cm;

    /** @var \stdClass The Document. */
    private \stdClass $document;

    protected function setUp(): void {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/mod/annotatepdfseminars/lib.php');
        parent::setUp();
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $this->cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);

        $this->setUser($generator->create_and_enrol($this->course, 'editingteacher'));
        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => 'reading.pdf',
        ], __DIR__ . '/fixtures/reading.pdf');
        $this->document = (new documents($this->cm))->add('Chapter four', $draftitemid);
    }

    public function test_someone_outside_the_course_is_refused(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        // In tests, require_login() refuses by throwing instead of redirecting to the login page.
        // Successful sending is covered by Behat: Moodle closes every output buffer while sending a file.
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('redirecterrordetected', 'error'));
        \annotatepdfseminars_pluginfile(
            $this->course,
            $this->cm,
            $this->cm->context,
            documents::FILEAREA,
            [$this->document->id, 'reading.pdf'],
            false,
            ['dontdie' => true]
        );
    }

    public function test_a_hidden_documents_pdf_is_refused_to_students(): void {
        // A welcome email would set up the page's theme, after which require_login() cannot set the course.
        set_config('sendcoursewelcomemessage', 0, 'enrol_manual');
        $this->setAdminUser();
        (new documents($this->cm))->set_hidden($this->document->id, true);
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        // Course module details, such as whether it is visible, are worked out per user: fetch them for the student.
        $cm = get_fast_modinfo($this->course->id, $student->id)->get_cm($this->cm->id);

        $this->assertFalse(\annotatepdfseminars_pluginfile(
            $this->course,
            $cm,
            $cm->context,
            documents::FILEAREA,
            [$this->document->id, 'reading.pdf'],
            false,
            ['dontdie' => true]
        ));
    }
}
