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
 * Tests for replying to Annotations and to Replies.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\replies
 */
final class replies_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \cm_info The Activity's course module. */
    private \cm_info $cm;

    /** @var int The Annotation being discussed. */
    private int $annotationid;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $this->cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $plugingenerator = $generator->get_plugin_generator('mod_annotatepdfseminars');
        $document = $plugingenerator->create_document(['cmid' => $this->cm->id]);
        $author = $generator->create_and_enrol($this->course, 'student');
        $this->annotationid = $plugingenerator->create_annotation(
            ['documentid' => $document->id, 'userid' => $author->id, 'comment' => 'Why start here?']
        );
    }

    /**
     * Enrol a new user and make them the current user.
     *
     * @param string $role The role's short name.
     * @param array $fields User fields, such as names.
     * @return \stdClass The user.
     */
    private function become(string $role, array $fields = []): \stdClass {
        $user = $this->getDataGenerator()->create_and_enrol($this->course, $role, $fields);
        $this->setUser($user);
        return $user;
    }

    public function test_replies_to_an_annotation_and_to_a_reply_form_a_thread(): void {
        $this->become('student', ['firstname' => 'Carl', 'lastname' => 'Cole']);
        $first = (new replies($this->cm, $this->annotationid))->add('Because of the title.');
        $this->become('student', ['firstname' => 'Dee', 'lastname' => 'Diaz']);
        (new replies($this->cm, $this->annotationid))->add('I read it differently.');
        $this->become('student', ['firstname' => 'Eve', 'lastname' => 'Ely']);
        (new replies($this->cm, $this->annotationid))->add('Which title?', $first);

        $thread = (new replies($this->cm, $this->annotationid))->list();

        $summary = array_map(fn($reply) => [$reply->depth, $reply->author, strip_tags($reply->commenthtml)], $thread);
        $this->assertSame([
            [1, 'Carl Cole', 'Because of the title.'],
            [2, 'Eve Ely', 'Which title?'],
            [1, 'Dee Diaz', 'I read it differently.'],
        ], $summary);
        $this->assertSame($first, $thread[1]->parentid);
        $this->assertNull($thread[0]->parentid);
    }

    public function test_a_reply_without_a_comment_is_refused(): void {
        $this->become('student');
        $replies = new replies($this->cm, $this->annotationid);

        try {
            $replies->add(" \n ");
            $this->fail('A Reply without a comment was accepted.');
        } catch (\moodle_exception $e) {
            $this->assertSame('commentrequired', $e->errorcode);
        }
        $this->assertSame([], $replies->list());
    }

    public function test_someone_without_permission_to_annotate_cannot_reply(): void {
        global $DB;
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/annotatepdfseminars:annotate', CAP_PROHIBIT, $studentrole, $this->cm->context->id);
        $this->become('student');

        $this->expectException(\required_capability_exception::class);
        (new replies($this->cm, $this->annotationid))->add('A reply');
    }

    public function test_a_reply_cannot_respond_to_a_reply_in_another_thread(): void {
        global $DB;
        $this->become('student');
        $documentid = $DB->get_field('annotatepdfseminars_annot', 'documentid', ['id' => $this->annotationid]);
        $otherannotation = $this->getDataGenerator()->get_plugin_generator('mod_annotatepdfseminars')->create_annotation(
            ['documentid' => $documentid, 'userid' => get_admin()->id, 'comment' => 'Another thread']
        );
        $elsewhere = (new replies($this->cm, $otherannotation))->add('In the other thread.');

        $this->expectException(\invalid_parameter_exception::class);
        (new replies($this->cm, $this->annotationid))->add('A reply', $elsewhere);
    }

    public function test_an_annotation_from_another_activity_cannot_be_replied_to(): void {
        $other = $this->getDataGenerator()->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $othercm = get_fast_modinfo($this->course)->get_cm($other->cmid);
        $this->become('student');

        $this->expectException(\dml_missing_record_exception::class);
        new replies($othercm, $this->annotationid);
    }

    public function test_listed_replies_say_whose_they_are_and_carry_the_teacher_badge(): void {
        $teacher = $this->become('teacher');
        (new replies($this->cm, $this->annotationid))->add('Look again at the first line.');
        $this->become('student');
        (new replies($this->cm, $this->annotationid))->add('Thanks.');

        [$teachers, $students] = (new replies($this->cm, $this->annotationid))->list();

        $this->assertTrue($teachers->isteacher);
        $this->assertFalse($teachers->isown);
        $this->assertFalse($students->isteacher);
        $this->assertTrue($students->isown);
    }

    public function test_an_author_edits_their_reply_and_only_they_can(): void {
        $this->become('student');
        $replies = new replies($this->cm, $this->annotationid);
        $id = $replies->add('First thoughts.');

        $replies->edit($id, 'Second thoughts.');
        $this->assertTrue($replies->list()[0]->isedited);
        $this->assertStringContainsString('Second thoughts.', $replies->list()[0]->commenthtml);

        $this->become('editingteacher');
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('notyours', 'annotatepdfseminars'));
        (new replies($this->cm, $this->annotationid))->edit($id, 'Not yours.');
    }

    public function test_deleting_a_reply_with_replies_leaves_a_placeholder(): void {
        $this->become('student');
        $replies = new replies($this->cm, $this->annotationid);
        $first = $replies->add('First.');
        $this->become('student');
        (new replies($this->cm, $this->annotationid))->add('Answer to first.', $first);
        $this->setUser(\core_user::get_user($this->author_of($first)));

        $replies->delete($first);

        [$placeholder, $answer] = $replies->list();
        $this->assertTrue($placeholder->isdeleted);
        $this->assertSame('', $placeholder->author);
        $this->assertSame('', $placeholder->commenthtml);
        $this->assertStringContainsString('Answer to first.', $answer->commenthtml);
        $this->assertSame(2, $answer->depth);
    }

    public function test_placeholders_disappear_once_nothing_is_left_beneath_them(): void {
        global $DB;
        $annotationauthor = \core_user::get_user($DB->get_field(annotations::TABLE, 'userid', ['id' => $this->annotationid]));
        $carl = $this->become('student');
        $first = (new replies($this->cm, $this->annotationid))->add('First.');
        $dee = $this->become('student');
        $answer = (new replies($this->cm, $this->annotationid))->add('Answer.', $first);

        $this->setUser($annotationauthor);
        $documentid = $DB->get_field(annotations::TABLE, 'documentid', ['id' => $this->annotationid]);
        (new annotations($this->cm, $documentid))->delete($this->annotationid);
        $this->setUser($carl);
        (new replies($this->cm, $this->annotationid))->delete($first);
        $this->assertTrue($DB->record_exists(annotations::TABLE, ['id' => $this->annotationid]));

        $this->setUser($dee);
        (new replies($this->cm, $this->annotationid))->delete($answer);

        $this->assertFalse($DB->record_exists(replies::TABLE, ['annotationid' => $this->annotationid]));
        $this->assertFalse($DB->record_exists(annotations::TABLE, ['id' => $this->annotationid]));
    }

    public function test_a_teacher_can_delete_a_students_reply_but_another_student_cannot(): void {
        $this->become('student');
        $id = (new replies($this->cm, $this->annotationid))->add('Mine.');

        $this->become('student');
        try {
            (new replies($this->cm, $this->annotationid))->delete($id);
            $this->fail('A student deleted another student\'s Reply.');
        } catch (\required_capability_exception $e) {
            $this->assertCount(1, (new replies($this->cm, $this->annotationid))->list());
        }

        $this->become('teacher');
        (new replies($this->cm, $this->annotationid))->delete($id);
        $this->assertSame([], (new replies($this->cm, $this->annotationid))->list());
    }

    public function test_no_one_can_reply_to_a_deleted_post(): void {
        $this->become('student');
        $first = (new replies($this->cm, $this->annotationid))->add('First.');
        $this->become('student');
        (new replies($this->cm, $this->annotationid))->add('Answer.', $first);
        $this->setUser(\core_user::get_user($this->author_of($first)));
        (new replies($this->cm, $this->annotationid))->delete($first);

        $this->expectException(\invalid_parameter_exception::class);
        (new replies($this->cm, $this->annotationid))->add('To the deleted one.', $first);
    }

    /**
     * The author of a Reply.
     *
     * @param int $id The Reply's id.
     * @return int The author's user id.
     */
    private function author_of(int $id): int {
        global $DB;
        return (int) $DB->get_field(replies::TABLE, 'userid', ['id' => $id]);
    }
}
