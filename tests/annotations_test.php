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
 * Tests for adding and listing the Annotations on a Document.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\annotations
 */
final class annotations_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \cm_info The Activity's course module. */
    private \cm_info $cm;

    /** @var \stdClass The Document being annotated. */
    private \stdClass $document;

    /** @var array The rectangles of a Highlight on its page, as fractions of the page's width and height. */
    private const RECTS = [['x' => 0.1, 'y' => 0.08, 'width' => 0.5, 'height' => 0.03]];

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $this->cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $this->document = $generator->get_plugin_generator('mod_annotatepdfseminars')->create_document(
            ['cmid' => $this->cm->id, 'title' => 'Chapter four']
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

    public function test_a_student_highlights_a_passage_that_another_student_sees_under_their_name(): void {
        $this->become('student', ['firstname' => 'Bea', 'lastname' => 'Brown']);
        (new annotations($this->cm, $this->document->id))
            ->add_highlight(1, self::RECTS, 'Week three reading', 'Why does the author start here?');

        $this->become('student');
        $listed = (new annotations($this->cm, $this->document->id))->list();

        $this->assertCount(1, $listed);
        $this->assertSame('Bea Brown', $listed[0]->author);
        $this->assertSame('Week three reading', $listed[0]->quote);
        $this->assertSame(1, $listed[0]->page);
        $this->assertEquals(self::RECTS, $listed[0]->rects);
        $this->assertStringContainsString('Why does the author start here?', $listed[0]->commenthtml);
    }

    public function test_a_highlight_without_a_comment_is_refused(): void {
        $this->become('student');
        $annotations = new annotations($this->cm, $this->document->id);

        try {
            $annotations->add_highlight(1, self::RECTS, 'Week three reading', "  \n ");
            $this->fail('A Highlight without a comment was accepted.');
        } catch (\moodle_exception $e) {
            $this->assertSame('commentrequired', $e->errorcode);
        }
        $this->assertSame([], $annotations->list());
    }

    public function test_someone_without_permission_to_annotate_is_refused(): void {
        global $DB;
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/annotatepdfseminars:annotate', CAP_PROHIBIT, $studentrole, $this->cm->context->id);
        $this->become('student');

        $this->expectException(\required_capability_exception::class);
        (new annotations($this->cm, $this->document->id))->add_highlight(1, self::RECTS, 'Week three', 'A comment');
    }

    public function test_listed_annotations_say_whose_they_are_and_carry_the_teacher_badge(): void {
        $teacher = $this->become('teacher');
        (new annotations($this->cm, $this->document->id))->add_highlight(1, self::RECTS, 'Week three', 'Start here.');
        $this->become('student');
        (new annotations($this->cm, $this->document->id))->add_highlight(2, self::RECTS, 'Continues', 'I agree.');

        $asstudent = (new annotations($this->cm, $this->document->id))->list();
        $this->setUser($teacher);
        $asteacher = (new annotations($this->cm, $this->document->id))->list();

        [$teachers, $students] = $asstudent;
        $this->assertTrue($teachers->isteacher);
        $this->assertFalse($teachers->isown);
        $this->assertFalse($students->isteacher);
        $this->assertTrue($students->isown);
        $this->assertTrue($asteacher[0]->isown);
        $this->assertFalse($asteacher[1]->isown);
    }

    public function test_comments_are_plain_text_with_clickable_links(): void {
        $this->become('student');
        $annotations = new annotations($this->cm, $this->document->id);
        $annotations->add_highlight(1, self::RECTS, 'Week three', 'Compare https://example.com/essay <script>alert(1)</script>');

        $html = $annotations->list()[0]->commenthtml;

        $this->assertStringContainsString('<a href="https://example.com/essay"', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    /**
     * Highlights that do not mark anything.
     *
     * @return array
     */
    public static function invalid_highlights(): array {
        $rects = [['x' => 0.1, 'y' => 0.08, 'width' => 0.5, 'height' => 0.03]];
        return [
            'page zero' => [0, $rects, 'Week three'],
            'no rectangles' => [1, [], 'Week three'],
            'a rectangle off the page' => [1, [['x' => 0.9, 'y' => 0.1, 'width' => 0.5, 'height' => 0.03]], 'Week three'],
            'a rectangle missing its height' => [1, [['x' => 0.1, 'y' => 0.1, 'width' => 0.5]], 'Week three'],
            'no quoted text' => [1, $rects, '   '],
        ];
    }

    /**
     * Each kind of invalid Highlight is refused.
     *
     * @dataProvider invalid_highlights
     * @param int $page The page.
     * @param array $rects The rectangles.
     * @param string $quote The quoted text.
     */
    public function test_a_highlight_must_mark_a_passage_on_a_page(int $page, array $rects, string $quote): void {
        $this->become('student');

        $this->expectException(\invalid_parameter_exception::class);
        (new annotations($this->cm, $this->document->id))->add_highlight($page, $rects, $quote, 'A comment');
    }

    public function test_an_area_marks_a_box_on_a_page_and_is_listed_as_an_area(): void {
        $this->become('student', ['firstname' => 'Bea', 'lastname' => 'Brown']);
        $box = ['x' => 0.2, 'y' => 0.4, 'width' => 0.3, 'height' => 0.25];
        (new annotations($this->cm, $this->document->id))->add_area(2, $box, 'What does this figure show?');
        (new annotations($this->cm, $this->document->id))->add_highlight(1, self::RECTS, 'Week three', 'A passage.');

        $this->become('student');
        $listed = (new annotations($this->cm, $this->document->id))->list();

        $areas = array_values(array_filter($listed, fn($annotation) => $annotation->kind === annotations::AREA));
        $this->assertCount(1, $areas);
        $this->assertSame(2, $areas[0]->page);
        $this->assertEquals([$box], $areas[0]->rects);
        $this->assertNull($areas[0]->quote);
        $this->assertSame('Bea Brown', $areas[0]->author);
        $this->assertStringContainsString('What does this figure show?', $areas[0]->commenthtml);
        $highlights = array_filter($listed, fn($annotation) => $annotation->kind === annotations::HIGHLIGHT);
        $this->assertCount(1, $highlights);
    }

    /**
     * Areas that do not mark a box on a page.
     *
     * @return array
     */
    public static function invalid_areas(): array {
        return [
            'page zero' => [0, ['x' => 0.1, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2], 'A comment'],
            'off the page' => [1, ['x' => 0.9, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2], 'A comment'],
            'no size' => [1, ['x' => 0.1, 'y' => 0.1, 'width' => 0, 'height' => 0.2], 'A comment'],
        ];
    }

    /**
     * Each kind of invalid Area is refused.
     *
     * @dataProvider invalid_areas
     * @param int $page The page.
     * @param array $box The box.
     * @param string $comment The comment.
     */
    public function test_an_area_must_mark_a_box_on_a_page(int $page, array $box, string $comment): void {
        $this->become('student');

        $this->expectException(\invalid_parameter_exception::class);
        (new annotations($this->cm, $this->document->id))->add_area($page, $box, $comment);
    }

    public function test_an_area_needs_a_comment_and_permission_to_annotate(): void {
        global $DB;
        $box = ['x' => 0.1, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2];
        $this->become('student');
        try {
            (new annotations($this->cm, $this->document->id))->add_area(1, $box, ' ');
            $this->fail('An Area without a comment was accepted.');
        } catch (\moodle_exception $e) {
            $this->assertSame('commentrequired', $e->errorcode);
        }

        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/annotatepdfseminars:annotate', CAP_PROHIBIT, $studentrole, $this->cm->context->id);
        $this->expectException(\required_capability_exception::class);
        (new annotations($this->cm, $this->document->id))->add_area(1, $box, 'A comment');
    }

    public function test_annotations_are_listed_in_reading_order(): void {
        $this->become('student');
        $annotations = new annotations($this->cm, $this->document->id);
        $box = fn(float $x, float $y) => ['x' => $x, 'y' => $y, 'width' => 0.1, 'height' => 0.05];
        $annotations->add_area(2, $box(0.1, 0.1), 'Page two, top');
        $annotations->add_area(1, $box(0.5, 0.6), 'Page one, lower right');
        $annotations->add_area(1, $box(0.1, 0.6), 'Page one, lower left');
        $annotations->add_highlight(1, [$box(0.3, 0.2)], 'Week three', 'Page one, top');

        $comments = array_map(fn($annotation) => strip_tags($annotation->commenthtml), $annotations->list());

        $this->assertSame(['Page one, top', 'Page one, lower left', 'Page one, lower right', 'Page two, top'], $comments);
    }

    public function test_an_author_edits_their_comment_and_it_is_marked_as_edited(): void {
        $this->become('student');
        $annotations = new annotations($this->cm, $this->document->id);
        $id = $annotations->add_highlight(1, self::RECTS, 'Week three', 'First thoughts.');
        $this->assertFalse($annotations->list()[0]->isedited);

        $annotations->edit($id, 'Second thoughts.');

        $listed = $annotations->list()[0];
        $this->assertStringContainsString('Second thoughts.', $listed->commenthtml);
        $this->assertTrue($listed->isedited);
    }

    public function test_only_the_author_can_edit_even_teachers_cannot(): void {
        $this->become('student');
        $id = (new annotations($this->cm, $this->document->id))->add_highlight(1, self::RECTS, 'Week three', 'Mine.');

        foreach (['student', 'editingteacher'] as $role) {
            $this->become($role);
            try {
                (new annotations($this->cm, $this->document->id))->edit($id, 'Not yours.');
                $this->fail("Someone with the {$role} role edited another person's Annotation.");
            } catch (\moodle_exception $e) {
                $this->assertSame('notyours', $e->errorcode);
            }
        }
        $this->assertStringContainsString('Mine.', (new annotations($this->cm, $this->document->id))->list()[0]->commenthtml);
    }

    public function test_an_edited_comment_is_still_required(): void {
        $this->become('student');
        $annotations = new annotations($this->cm, $this->document->id);
        $id = $annotations->add_highlight(1, self::RECTS, 'Week three', 'Mine.');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('commentrequired', 'annotatepdfseminars'));
        $annotations->edit($id, '   ');
    }

    public function test_deleting_an_annotation_without_replies_removes_it(): void {
        $this->become('student');
        $annotations = new annotations($this->cm, $this->document->id);
        $id = $annotations->add_highlight(1, self::RECTS, 'Week three', 'Mine.');

        $annotations->delete($id);

        $this->assertSame([], $annotations->list());
    }

    public function test_deleting_an_annotation_with_replies_leaves_a_placeholder_and_keeps_the_replies(): void {
        $this->become('student');
        $annotations = new annotations($this->cm, $this->document->id);
        $id = $annotations->add_highlight(1, self::RECTS, 'Week three', 'Mine.');
        $this->become('student');
        (new replies($this->cm, $id))->add('A reply that should survive.');
        $this->setUser(\core_user::get_user($this->get_author_of($id)));

        $annotations->delete($id);

        $listed = $annotations->list();
        $this->assertCount(1, $listed);
        $this->assertTrue($listed[0]->isdeleted);
        $this->assertSame('', $listed[0]->author);
        $this->assertSame('', $listed[0]->commenthtml);
        $this->assertNull($listed[0]->quote);
        $this->assertCount(1, (new replies($this->cm, $id))->list());
    }

    public function test_a_teacher_can_delete_a_students_annotation_but_another_student_cannot(): void {
        $this->become('student');
        $id = (new annotations($this->cm, $this->document->id))->add_highlight(1, self::RECTS, 'Week three', 'Mine.');

        $this->become('student');
        try {
            (new annotations($this->cm, $this->document->id))->delete($id);
            $this->fail('A student deleted another student\'s Annotation.');
        } catch (\required_capability_exception $e) {
            $this->assertCount(1, (new annotations($this->cm, $this->document->id))->list());
        }

        $this->become('teacher');
        (new annotations($this->cm, $this->document->id))->delete($id);
        $this->assertSame([], (new annotations($this->cm, $this->document->id))->list());
    }

    /**
     * The author of an Annotation.
     *
     * @param int $id The Annotation's id.
     * @return int The author's user id.
     */
    private function get_author_of(int $id): int {
        global $DB;
        return (int) $DB->get_field(annotations::TABLE, 'userid', ['id' => $id]);
    }
}
