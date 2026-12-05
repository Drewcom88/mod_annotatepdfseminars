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
 * Tests for reacting to Annotations and Replies.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\reactions
 */
final class reactions_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \cm_info The Activity's course module. */
    private \cm_info $cm;

    /** @var int An Annotation. */
    private int $annotationid;

    /** @var int A Reply to it. */
    private int $replyid;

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
        $this->replyid = $plugingenerator->create_reply(
            ['annotationid' => $this->annotationid, 'userid' => $author->id, 'comment' => 'Because.']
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

    public function test_toggling_a_reaction_adds_it_and_toggling_again_removes_it(): void {
        $this->become('student');
        $reactions = new reactions($this->cm);

        $this->assertTrue($reactions->toggle(reactions::ANNOTATION, $this->annotationid, 'heart'));
        $chips = $reactions->chips(reactions::ANNOTATION, [$this->annotationid])[$this->annotationid];
        $this->assertSame(['heart'], array_column($chips, 'type'));
        $this->assertSame(1, $chips[0]['count']);
        $this->assertTrue($chips[0]['reacted']);

        $this->assertFalse($reactions->toggle(reactions::ANNOTATION, $this->annotationid, 'heart'));
        $this->assertSame([], $reactions->chips(reactions::ANNOTATION, [$this->annotationid])[$this->annotationid]);
    }

    public function test_chips_count_everyone_in_the_fixed_order_with_one_of_each_type_per_person(): void {
        $this->become('student');
        (new reactions($this->cm))->toggle(reactions::REPLY, $this->replyid, 'thinking');
        (new reactions($this->cm))->toggle(reactions::REPLY, $this->replyid, 'thumbsup');
        $this->become('student');
        (new reactions($this->cm))->toggle(reactions::REPLY, $this->replyid, 'thumbsup');

        $chips = (new reactions($this->cm))->chips(reactions::REPLY, [$this->replyid])[$this->replyid];

        $this->assertSame(['thumbsup', 'thinking'], array_column($chips, 'type'));
        $this->assertSame([2, 1], array_column($chips, 'count'));
        $this->assertSame([true, false], array_column($chips, 'reacted'));
    }

    public function test_an_unknown_reaction_type_is_refused(): void {
        $this->become('student');

        $this->expectException(\invalid_parameter_exception::class);
        (new reactions($this->cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'rocket');
    }

    public function test_a_post_in_another_activity_is_refused(): void {
        $other = $this->getDataGenerator()->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $othercm = get_fast_modinfo($this->course)->get_cm($other->cmid);
        $this->become('student');

        $this->expectException(\dml_missing_record_exception::class);
        (new reactions($othercm))->toggle(reactions::REPLY, $this->replyid, 'heart');
    }

    public function test_a_placeholder_cannot_be_reacted_to(): void {
        global $DB;
        $this->become('student');
        (new replies($this->cm, $this->annotationid))->add('Keeps the Annotation as a placeholder.');
        $DB->set_field(annotations::TABLE, 'deleted', 1, ['id' => $this->annotationid]);

        $this->expectException(\dml_missing_record_exception::class);
        (new reactions($this->cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'heart');
    }

    public function test_someone_without_permission_to_annotate_cannot_react(): void {
        global $DB;
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/annotatepdfseminars:annotate', CAP_PROHIBIT, $studentrole, $this->cm->context->id);
        $this->become('student');

        $this->expectException(\required_capability_exception::class);
        (new reactions($this->cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'heart');
    }

    public function test_chips_describe_who_reacted_unless_the_viewer_may_not_see(): void {
        global $DB;
        $this->become('student', ['firstname' => 'Ann', 'lastname' => 'Arch']);
        (new reactions($this->cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'heart');
        $this->become('student');
        (new reactions($this->cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'heart');

        $chip = (new reactions($this->cm))->chips(reactions::ANNOTATION, [$this->annotationid])[$this->annotationid][0];
        $this->assertSame('Heart (2): You and Ann Arch', $chip['description']);

        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/annotatepdfseminars:viewreactors', CAP_PROHIBIT, $studentrole, $this->cm->context->id);
        $chip = (new reactions($this->cm))->chips(reactions::ANNOTATION, [$this->annotationid])[$this->annotationid][0];
        $this->assertSame('Heart (2)', $chip['description']);
    }

    public function test_deleting_posts_removes_their_reactions_even_when_a_placeholder_stays(): void {
        global $DB;
        $this->become('student');
        (new reactions($this->cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'heart');
        (new reactions($this->cm))->toggle(reactions::REPLY, $this->replyid, 'tick');
        $this->setAdminUser();
        $documentid = $DB->get_field(annotations::TABLE, 'documentid', ['id' => $this->annotationid]);

        // The Annotation has a Reply, so it stays as a placeholder.
        (new annotations($this->cm, $documentid))->delete($this->annotationid);
        $this->assertFalse($DB->record_exists(reactions::TABLE, ['posttype' => reactions::ANNOTATION]));

        (new replies($this->cm, $this->annotationid))->delete($this->replyid);
        $this->assertFalse($DB->record_exists(reactions::TABLE, ['posttype' => reactions::REPLY]));
    }
}
