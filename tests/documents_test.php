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

    /**
     * Add Documents as the Teacher, in order.
     *
     * @param string ...$titles Their titles.
     * @return int[] Their ids, by title.
     */
    private function add_documents(string ...$titles): array {
        $this->setUser($this->teacher);
        $ids = [];
        foreach ($titles as $title) {
            $ids[$title] = (int) (new documents($this->cm))->add($title, $this->upload('reading.pdf'))->id;
        }
        return $ids;
    }

    /**
     * The titles of the Documents the current user sees, in order.
     *
     * @return string[]
     */
    private function listed_titles(): array {
        return array_column((new documents($this->cm))->list(), 'title');
    }

    public function test_documents_are_listed_in_the_order_added_and_can_be_moved(): void {
        $ids = $this->add_documents('One', 'Two', 'Three');
        $this->assertSame(['One', 'Two', 'Three'], $this->listed_titles());

        (new documents($this->cm))->move($ids['Three'], -1);
        $this->assertSame(['One', 'Three', 'Two'], $this->listed_titles());

        (new documents($this->cm))->move($ids['One'], 1);
        $this->assertSame(['Three', 'One', 'Two'], $this->listed_titles());

        // Moving beyond either end changes nothing.
        (new documents($this->cm))->move($ids['Three'], -1);
        $this->assertSame(['Three', 'One', 'Two'], $this->listed_titles());
    }

    public function test_hidden_documents_are_kept_from_students_but_not_teachers(): void {
        $ids = $this->add_documents('One', 'Two');
        (new documents($this->cm))->set_hidden($ids['Two'], true);

        $this->assertSame(['One', 'Two'], $this->listed_titles());
        $this->assertSame([false, true], array_map(fn($d) => (bool) $d->hidden, (new documents($this->cm))->list()));

        $this->setUser($this->student);
        $this->assertSame(['One'], $this->listed_titles());
        try {
            (new documents($this->cm))->get($ids['Two']);
            $this->fail('A student got a hidden Document.');
        } catch (\dml_missing_record_exception $e) {
            $this->assertInstanceOf(\dml_missing_record_exception::class, $e);
        }

        $this->setUser($this->teacher);
        (new documents($this->cm))->set_hidden($ids['Two'], false);
        $this->setUser($this->student);
        $this->assertSame(['One', 'Two'], $this->listed_titles());
    }

    public function test_a_teacher_renames_a_document_and_replaces_its_pdf_until_it_has_annotations(): void {
        $ids = $this->add_documents('One');
        $documents = new documents($this->cm);

        $documents->update($ids['One'], 'Chapter one', $this->upload('reading.pdf', 'revised.pdf'));
        $document = $documents->get($ids['One']);
        $this->assertSame('Chapter one', $document->title);
        $this->assertStringEndsWith('/revised.pdf', $documents->pdf_url($document)->out(false));
        $this->assertTrue($documents->can_replace_pdf($ids['One']));

        $this->getDataGenerator()->get_plugin_generator('mod_annotatepdfseminars')->create_annotation(
            ['documentid' => $ids['One'], 'userid' => $this->student->id, 'comment' => 'Now it has an annotation.']
        );
        $this->assertFalse($documents->can_replace_pdf($ids['One']));

        // Renaming still works; a new PDF is refused.
        $documents->update($ids['One'], 'Chapter one (revised)', null);
        $this->assertSame('Chapter one (revised)', $documents->get($ids['One'])->title);
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('pdflocked', 'annotatepdfseminars'));
        $documents->update($ids['One'], 'Chapter one', $this->upload('reading.pdf', 'other.pdf'));
    }

    public function test_only_people_who_manage_documents_can_change_them(): void {
        $ids = $this->add_documents('One', 'Two');
        $this->setUser($this->student);
        $documents = new documents($this->cm);

        foreach (
            [
            'move' => fn() => $documents->move($ids['Two'], -1),
            'hide' => fn() => $documents->set_hidden($ids['One'], true),
            'rename' => fn() => $documents->update($ids['One'], 'Mine now', null),
            ] as $name => $change
        ) {
            try {
                $change();
                $this->fail("A student could {$name} a Document.");
            } catch (\required_capability_exception $e) {
                $this->assertInstanceOf(\required_capability_exception::class, $e);
            }
        }
        $this->assertSame(['One', 'Two'], $this->listed_titles());
    }

    public function test_a_teacher_deletes_a_document_while_it_has_no_annotations(): void {
        $ids = $this->add_documents('One', 'Two', 'Three');
        $documents = new documents($this->cm);
        $this->assertTrue($documents->can_delete($ids['Two']));

        $sink = $this->redirectEvents();
        $documents->delete($ids['Two']);
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame(['One', 'Three'], $this->listed_titles());
        $this->assertSame([], get_file_storage()->get_area_files(
            $this->cm->context->id,
            'mod_annotatepdfseminars',
            documents::FILEAREA,
            $ids['Two'],
            'id',
            false
        ));
        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(event\document_deleted::class, $event);
        $this->assertEquals($ids['Two'], $event->objectid);
        $this->assertEquals($this->cm->context, $event->get_context());
        $this->assertNotEmpty($event->get_description());
    }

    public function test_a_document_with_annotations_cannot_be_deleted(): void {
        global $DB;
        $ids = $this->add_documents('One');
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_annotatepdfseminars');
        $annotationid = $generator->create_annotation(
            ['documentid' => $ids['One'], 'userid' => $this->student->id, 'comment' => 'Kept.']
        );
        // Even a placeholder, kept for its Replies, counts.
        $DB->set_field(annotations::TABLE, 'deleted', 1, ['id' => $annotationid]);
        $documents = new documents($this->cm);
        $this->assertFalse($documents->can_delete($ids['One']));

        try {
            $documents->delete($ids['One']);
            $this->fail('A Document with annotations was deleted.');
        } catch (\moodle_exception $e) {
            $this->assertSame('documenthasannotations', $e->errorcode);
        }
        $this->assertSame(['One'], $this->listed_titles());
    }

    public function test_a_student_cannot_delete_a_document(): void {
        $ids = $this->add_documents('One');
        $this->setUser($this->student);

        $this->expectException(\required_capability_exception::class);
        (new documents($this->cm))->delete($ids['One']);
    }
}
