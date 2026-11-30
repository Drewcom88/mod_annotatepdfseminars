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
}
