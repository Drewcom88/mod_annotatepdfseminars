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

namespace mod_annotatepdfseminars\privacy;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use mod_annotatepdfseminars\annotations;

/**
 * Tests for finding, exporting and deleting people's Annotations on request.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \cm_info The Activity's course module. */
    private \cm_info $cm;

    /** @var \stdClass The Document. */
    private \stdClass $document;

    /** @var \stdClass A Student who has annotated. */
    private \stdClass $bea;

    /** @var \stdClass Another Student who has annotated. */
    private \stdClass $carl;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $this->cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $this->document = $generator->get_plugin_generator('mod_annotatepdfseminars')
            ->create_document(['cmid' => $this->cm->id, 'title' => 'Chapter four']);
        $this->bea = $this->annotate_as_new_student('Bea\'s comment');
        $this->carl = $this->annotate_as_new_student('Carl\'s comment');
        $this->setUser();
    }

    /**
     * Enrol a new Student who adds one Highlight.
     *
     * @param string $comment The Highlight's comment.
     * @return \stdClass The Student.
     */
    private function annotate_as_new_student(string $comment): \stdClass {
        $student = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->setUser($student);
        (new annotations($this->cm, $this->document->id))->add_highlight(
            1,
            [['x' => 0.1, 'y' => 0.1, 'width' => 0.5, 'height' => 0.03]],
            'Week three',
            $comment
        );
        return $student;
    }

    /**
     * The comments of the Annotations on the Document.
     *
     * @return string[]
     */
    private function remaining_comments(): array {
        global $DB;
        return array_values($DB->get_fieldset_sql(
            'SELECT comment FROM {annotatepdfseminars_annot} WHERE documentid = ? ORDER BY id',
            [$this->document->id]
        ));
    }

    public function test_an_annotators_contexts_and_the_contexts_people_annotated_in_are_found(): void {
        $this->assertEquals([$this->cm->context->id], provider::get_contexts_for_userid($this->bea->id)->get_contextids());
        $this->assertEmpty(provider::get_contexts_for_userid($this->getDataGenerator()->create_user()->id)->get_contextids());

        $userlist = new userlist($this->cm->context, 'mod_annotatepdfseminars');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing([$this->bea->id, $this->carl->id], $userlist->get_userids());
    }

    public function test_a_persons_annotations_are_exported(): void {
        provider::export_user_data(new approved_contextlist($this->bea, 'mod_annotatepdfseminars', [$this->cm->context->id]));

        $data = writer::with_context($this->cm->context)->get_data([get_string('privacy:annotations', 'annotatepdfseminars')]);
        $this->assertCount(1, $data->annotations);
        $this->assertSame('Chapter four', $data->annotations[0]->document);
        $this->assertSame('Bea\'s comment', $data->annotations[0]->comment);
        $this->assertSame('Week three', $data->annotations[0]->quote);
    }

    public function test_a_persons_annotations_are_deleted(): void {
        provider::delete_data_for_user(new approved_contextlist($this->bea, 'mod_annotatepdfseminars', [$this->cm->context->id]));

        $this->assertSame(['Carl\'s comment'], $this->remaining_comments());
    }

    public function test_chosen_peoples_annotations_are_deleted(): void {
        provider::delete_data_for_users(new approved_userlist($this->cm->context, 'mod_annotatepdfseminars', [$this->carl->id]));

        $this->assertSame(['Bea\'s comment'], $this->remaining_comments());
    }

    public function test_everyones_annotations_in_an_activity_are_deleted(): void {
        provider::delete_data_for_all_users_in_context($this->cm->context);

        $this->assertSame([], $this->remaining_comments());
    }

    /**
     * Add a Reply to the first Annotation's thread as a given person.
     *
     * @param \stdClass $user The person.
     * @param string $comment The comment.
     * @param int|null $parentid The Reply being responded to.
     * @return int The Reply's id.
     */
    private function reply_as(\stdClass $user, string $comment, ?int $parentid = null): int {
        global $DB;
        $this->setUser($user);
        $annotationid = $DB->get_field('annotatepdfseminars_annot', 'MIN(id)', ['documentid' => $this->document->id]);
        $id = (new \mod_annotatepdfseminars\replies($this->cm, $annotationid))->add($comment, $parentid);
        $this->setUser();
        return $id;
    }

    /**
     * The comments of the Replies on the Document.
     *
     * @return string[]
     */
    private function remaining_replies(): array {
        global $DB;
        return array_values($DB->get_fieldset_sql('SELECT comment FROM {annotatepdfseminars_reply} ORDER BY id'));
    }

    public function test_someone_who_only_replied_is_found_and_their_replies_exported(): void {
        $dee = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->reply_as($dee, 'Dee\'s reply');

        $this->assertEquals([$this->cm->context->id], provider::get_contexts_for_userid($dee->id)->get_contextids());
        $userlist = new userlist($this->cm->context, 'mod_annotatepdfseminars');
        provider::get_users_in_context($userlist);
        $this->assertContains((int) $dee->id, array_map('intval', $userlist->get_userids()));

        provider::export_user_data(new approved_contextlist($dee, 'mod_annotatepdfseminars', [$this->cm->context->id]));
        $data = writer::with_context($this->cm->context)->get_data([get_string('privacy:replies', 'annotatepdfseminars')]);
        $this->assertSame('Dee\'s reply', $data->replies[0]->comment);
        $this->assertSame('Chapter four', $data->replies[0]->document);
    }

    public function test_a_persons_replies_are_deleted_leaving_placeholders_for_others_replies(): void {
        $dee = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $deesreply = $this->reply_as($dee, 'Dee\'s reply');
        $this->reply_as($this->carl, 'Carl answers Dee', $deesreply);
        $this->reply_as($this->carl, 'Carl\'s own reply');

        provider::delete_data_for_user(new approved_contextlist($dee, 'mod_annotatepdfseminars', [$this->cm->context->id]));

        $this->assertSame(['', 'Carl answers Dee', 'Carl\'s own reply'], $this->remaining_replies());
        $this->assertEmpty(provider::get_contexts_for_userid($dee->id)->get_contextids());
    }

    public function test_deleting_a_persons_annotation_keeps_others_replies_under_a_placeholder(): void {
        $this->reply_as($this->carl, 'Carl replies to Bea');

        provider::delete_data_for_users(new approved_userlist($this->cm->context, 'mod_annotatepdfseminars', [$this->bea->id]));

        $this->assertSame(['', 'Carl\'s comment'], $this->remaining_comments());
        $this->assertSame(['Carl replies to Bea'], $this->remaining_replies());
        $this->assertEmpty(provider::get_contexts_for_userid($this->bea->id)->get_contextids());
    }

    public function test_everyones_replies_in_an_activity_are_deleted(): void {
        $this->reply_as($this->carl, 'Carl replies to Bea');

        provider::delete_data_for_all_users_in_context($this->cm->context);

        $this->assertSame([], $this->remaining_replies());
    }

    /**
     * React to the first Annotation as a given person.
     *
     * @param \stdClass $user The person.
     * @param string $reaction The Reaction type.
     */
    private function react_as(\stdClass $user, string $reaction): void {
        global $DB;
        $this->setUser($user);
        $annotationid = $DB->get_field('annotatepdfseminars_annot', 'MIN(id)', ['documentid' => $this->document->id]);
        (new \mod_annotatepdfseminars\reactions($this->cm))->toggle('annotation', $annotationid, $reaction);
        $this->setUser();
    }

    public function test_someone_who_only_reacted_is_found_and_their_reactions_exported(): void {
        $eve = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->react_as($eve, 'heart');

        $this->assertEquals([$this->cm->context->id], provider::get_contexts_for_userid($eve->id)->get_contextids());
        $userlist = new userlist($this->cm->context, 'mod_annotatepdfseminars');
        provider::get_users_in_context($userlist);
        $this->assertContains((int) $eve->id, array_map('intval', $userlist->get_userids()));

        provider::export_user_data(new approved_contextlist($eve, 'mod_annotatepdfseminars', [$this->cm->context->id]));
        $data = writer::with_context($this->cm->context)->get_data([get_string('privacy:reactions', 'annotatepdfseminars')]);
        $this->assertSame('Heart', $data->reactions[0]->reaction);
        $this->assertSame('Chapter four', $data->reactions[0]->document);
    }

    public function test_a_persons_reactions_are_deleted_and_everyones_with_the_activity(): void {
        global $DB;
        $eve = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        $this->react_as($eve, 'heart');
        $this->react_as($this->carl, 'tick');

        provider::delete_data_for_users(new approved_userlist($this->cm->context, 'mod_annotatepdfseminars', [$eve->id]));
        $this->assertSame(['tick'], array_values($DB->get_fieldset('annotatepdfseminars_react', 'reaction')));

        provider::delete_data_for_all_users_in_context($this->cm->context);
        $this->assertFalse($DB->record_exists('annotatepdfseminars_react', []));
    }
}
