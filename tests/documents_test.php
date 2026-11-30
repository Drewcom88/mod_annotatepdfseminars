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
 * Tests for adding and listing an Activity's Documents.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\documents
 */
final class documents_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \cm_info The Activity's course module. */
    private \cm_info $cm;

    /** @var \stdClass A Teacher in the course. */
    private \stdClass $teacher;

    /** @var \stdClass A Student in the course. */
    private \stdClass $student;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $this->cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->student = $generator->create_and_enrol($this->course, 'student');
    }

    /**
     * Put a fixture file into the current user's draft area, as an upload would.
     *
     * @param string $fixture The fixture's file name.
     * @param string|null $filename The name to give the uploaded file, if different.
     * @return int The draft item id.
     */
    private function upload(string $fixture, ?string $filename = null): int {
        global $USER;

        $draftitemid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_pathname([
            'contextid' => \context_user::instance($USER->id)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftitemid,
            'filepath' => '/',
            'filename' => $filename ?? $fixture,
        ], __DIR__ . '/fixtures/' . $fixture);
        return $draftitemid;
    }

    public function test_a_teacher_adds_a_document_that_everyone_sees_listed(): void {
        $this->setUser($this->teacher);
        (new documents($this->cm))->add('Chapter four', $this->upload('reading.pdf'));

        $this->setUser($this->student);
        $listed = (new documents($this->cm))->list();

        $this->assertCount(1, $listed);
        $this->assertSame('Chapter four', $listed[0]->title);
    }

    public function test_a_file_that_is_not_a_pdf_is_rejected(): void {
        $this->setUser($this->teacher);
        $documents = new documents($this->cm);

        try {
            $documents->add('Notes', $this->upload('notapdf.txt'));
            $this->fail('A non-PDF file was accepted.');
        } catch (\moodle_exception $e) {
            $this->assertSame('notapdf', $e->errorcode);
        }
        $this->assertSame([], $documents->list());
    }

    public function test_a_text_file_renamed_to_pdf_is_rejected(): void {
        $this->setUser($this->teacher);
        $documents = new documents($this->cm);

        $this->expectException(\moodle_exception::class);
        $documents->add('Notes', $this->upload('notapdf.txt', 'notes.pdf'));
    }

    public function test_a_student_cannot_add_a_document(): void {
        $this->setUser($this->student);

        $this->expectException(\required_capability_exception::class);
        (new documents($this->cm))->add('My notes', $this->upload('reading.pdf'));
    }
}
