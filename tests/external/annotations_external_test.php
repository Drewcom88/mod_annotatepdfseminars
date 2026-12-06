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

namespace mod_annotatepdfseminars\external;

use core_external\external_api;

/**
 * Access checks for the web services the viewer calls to add and get Annotations.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\external\add_annotation
 * @covers     \mod_annotatepdfseminars\external\get_annotations
 * @covers     \mod_annotatepdfseminars\external\add_reply
 * @covers     \mod_annotatepdfseminars\external\edit_annotation
 * @covers     \mod_annotatepdfseminars\external\delete_annotation
 * @covers     \mod_annotatepdfseminars\external\edit_reply
 * @covers     \mod_annotatepdfseminars\external\delete_reply
 * @covers     \mod_annotatepdfseminars\external\toggle_reaction
 */
final class annotations_external_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The Activity. */
    private \stdClass $activity;

    /** @var \stdClass A Document in the Activity. */
    private \stdClass $document;

    /** @var array A Highlight's rectangles. */
    private const RECTS = [['x' => 0.1, 'y' => 0.1, 'width' => 0.5, 'height' => 0.03]];

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->activity = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $this->document = $generator->get_plugin_generator('mod_annotatepdfseminars')
            ->create_document(['cmid' => $this->activity->cmid]);
    }

    /**
     * Add a Highlight through the web service, as the viewer does.
     *
     * @param int $cmid The Activity's course module id.
     * @param int $documentid The Document's id.
     * @return array The web service's result.
     */
    private function add(int $cmid, int $documentid): array {
        $result = add_annotation::execute($cmid, $documentid, 'highlight', 1, self::RECTS, 'Week three', 'A comment');
        return external_api::clean_returnvalue(add_annotation::execute_returns(), $result);
    }

    public function test_a_student_adds_and_gets_annotations_through_the_web_services(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));

        $added = $this->add($this->activity->cmid, $this->document->id);
        $result = external_api::clean_returnvalue(
            get_annotations::execute_returns(),
            get_annotations::execute($this->activity->cmid, $this->document->id)
        );

        $this->assertCount(1, $result['annotations']);
        $this->assertSame($added['id'], $result['annotations'][0]['id']);
    }

    public function test_someone_outside_the_course_is_refused(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\require_login_exception::class);
        $this->add($this->activity->cmid, $this->document->id);
    }

    public function test_a_document_from_another_activity_is_refused(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $other = $this->getDataGenerator()->create_module('annotatepdfseminars', ['course' => $this->course->id]);

        $this->expectException(\dml_missing_record_exception::class);
        $this->add($other->cmid, $this->document->id);
    }

    public function test_an_area_is_added_through_the_web_service(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));

        external_api::clean_returnvalue(add_annotation::execute_returns(), add_annotation::execute(
            $this->activity->cmid,
            $this->document->id,
            'area',
            2,
            [['x' => 0.2, 'y' => 0.2, 'width' => 0.3, 'height' => 0.3]],
            '',
            'A figure'
        ));
        $result = external_api::clean_returnvalue(
            get_annotations::execute_returns(),
            get_annotations::execute($this->activity->cmid, $this->document->id)
        );

        $this->assertSame('area', $result['annotations'][0]['kind']);
    }

    public function test_replies_are_added_and_come_back_threaded_with_their_annotation(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);

        $first = external_api::clean_returnvalue(
            add_reply::execute_returns(),
            add_reply::execute($this->activity->cmid, $annotation['id'], 'Because of the title.', 0)
        );
        external_api::clean_returnvalue(
            add_reply::execute_returns(),
            add_reply::execute($this->activity->cmid, $annotation['id'], 'Which title?', $first['id'])
        );
        $result = external_api::clean_returnvalue(
            get_annotations::execute_returns(),
            get_annotations::execute($this->activity->cmid, $this->document->id)
        );

        $replies = $result['annotations'][0]['replies'];
        $this->assertSame([1, 2], array_column($replies, 'depth'));
        $this->assertSame($first['id'], $replies[1]['parentid']);
    }

    public function test_someone_outside_the_course_cannot_reply(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\require_login_exception::class);
        add_reply::execute($this->activity->cmid, $annotation['id'], 'A reply', 0);
    }

    public function test_an_annotation_from_another_activity_cannot_be_replied_to(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);
        $other = $this->getDataGenerator()->create_module('annotatepdfseminars', ['course' => $this->course->id]);

        $this->expectException(\dml_missing_record_exception::class);
        add_reply::execute($other->cmid, $annotation['id'], 'A reply', 0);
    }

    /**
     * Call each edit and delete web service on a post, as the viewer does.
     *
     * @param int $cmid The Activity's course module id.
     * @param int $annotationid An Annotation.
     * @param int $replyid A Reply to it.
     * @return array Callables, by web service name.
     */
    private function edit_and_delete_calls(int $cmid, int $annotationid, int $replyid): array {
        return [
            'edit_annotation' => fn() => edit_annotation::execute($cmid, $annotationid, 'Edited'),
            'edit_reply' => fn() => edit_reply::execute($cmid, $replyid, 'Edited'),
            'delete_reply' => fn() => delete_reply::execute($cmid, $replyid),
            'delete_annotation' => fn() => delete_annotation::execute($cmid, $annotationid),
        ];
    }

    public function test_an_author_edits_and_deletes_through_the_web_services(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);
        $reply = add_reply::execute($this->activity->cmid, $annotation['id'], 'A reply', 0);
        $calls = $this->edit_and_delete_calls($this->activity->cmid, $annotation['id'], $reply['id']);

        $calls['edit_annotation']();
        $calls['edit_reply']();
        $listed = external_api::clean_returnvalue(
            get_annotations::execute_returns(),
            get_annotations::execute($this->activity->cmid, $this->document->id)
        )['annotations'];
        $this->assertTrue($listed[0]['isedited']);
        $this->assertTrue($listed[0]['replies'][0]['isedited']);

        $calls['delete_reply']();
        $calls['delete_annotation']();
        $listed = external_api::clean_returnvalue(
            get_annotations::execute_returns(),
            get_annotations::execute($this->activity->cmid, $this->document->id)
        )['annotations'];
        $this->assertSame([], $listed);
    }

    public function test_someone_outside_the_course_cannot_edit_or_delete(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);
        $reply = add_reply::execute($this->activity->cmid, $annotation['id'], 'A reply', 0);
        $this->setUser($this->getDataGenerator()->create_user());

        foreach ($this->edit_and_delete_calls($this->activity->cmid, $annotation['id'], $reply['id']) as $name => $call) {
            try {
                $call();
                $this->fail("{$name} let someone outside the course in.");
            } catch (\require_login_exception $e) {
                $this->assertInstanceOf(\require_login_exception::class, $e);
            }
        }
    }

    public function test_posts_from_another_activity_cannot_be_edited_or_deleted(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);
        $reply = add_reply::execute($this->activity->cmid, $annotation['id'], 'A reply', 0);
        $other = $this->getDataGenerator()->create_module('annotatepdfseminars', ['course' => $this->course->id]);

        foreach ($this->edit_and_delete_calls($other->cmid, $annotation['id'], $reply['id']) as $name => $call) {
            try {
                $call();
                $this->fail("{$name} reached a post in another activity.");
            } catch (\dml_missing_record_exception $e) {
                $this->assertInstanceOf(\dml_missing_record_exception::class, $e);
            }
        }
    }

    public function test_reactions_are_toggled_and_listed_with_each_post(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);
        $reply = add_reply::execute($this->activity->cmid, $annotation['id'], 'A reply', 0);

        $result = external_api::clean_returnvalue(
            toggle_reaction::execute_returns(),
            toggle_reaction::execute($this->activity->cmid, 'reply', $reply['id'], 'heart')
        );
        $this->assertTrue($result['added']);
        $this->assertSame(['heart'], array_column($result['chips'], 'type'));

        $listed = external_api::clean_returnvalue(
            get_annotations::execute_returns(),
            get_annotations::execute($this->activity->cmid, $this->document->id)
        )['annotations'];
        $this->assertSame([], $listed[0]['reactions']);
        $this->assertSame('heart', $listed[0]['replies'][0]['reactions'][0]['type']);
        $this->assertTrue($listed[0]['replies'][0]['reactions'][0]['reacted']);
    }

    public function test_someone_outside_the_course_cannot_react(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(\require_login_exception::class);
        toggle_reaction::execute($this->activity->cmid, 'annotation', $annotation['id'], 'heart');
    }

    public function test_a_post_in_another_activity_cannot_be_reacted_to(): void {
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));
        $annotation = $this->add($this->activity->cmid, $this->document->id);
        $other = $this->getDataGenerator()->create_module('annotatepdfseminars', ['course' => $this->course->id]);

        $this->expectException(\dml_missing_record_exception::class);
        toggle_reaction::execute($other->cmid, 'annotation', $annotation['id'], 'heart');
    }

    public function test_a_hidden_documents_annotations_are_refused_to_students(): void {
        $this->setAdminUser();
        $cm = get_fast_modinfo($this->course)->get_cm($this->activity->cmid);
        (new \mod_annotatepdfseminars\documents($cm))->set_hidden($this->document->id, true);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));

        foreach (
            [
            'get_annotations' => fn() => get_annotations::execute($this->activity->cmid, $this->document->id),
            'add_annotation' => fn() => $this->add($this->activity->cmid, $this->document->id),
            ] as $name => $call
        ) {
            try {
                $call();
                $this->fail("{$name} reached a hidden Document.");
            } catch (\dml_missing_record_exception $e) {
                $this->assertInstanceOf(\dml_missing_record_exception::class, $e);
            }
        }
    }

    public function test_a_closed_activity_refuses_new_annotations_through_the_web_service(): void {
        global $DB;
        $DB->set_field('annotatepdfseminars', 'timeclose', time() - DAYSECS, ['id' => $this->activity->id]);
        rebuild_course_cache($this->course->id, true);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'student'));

        try {
            $this->add($this->activity->cmid, $this->document->id);
            $this->fail('An annotation was added to a closed activity.');
        } catch (\moodle_exception $e) {
            $this->assertSame('activityclosed', $e->errorcode);
        }
    }
}
