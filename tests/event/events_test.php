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

namespace mod_annotatepdfseminars\event;

use mod_annotatepdfseminars\annotations;

/**
 * Tests for the events logged when people annotate.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\event\annotation_created
 * @covers     \mod_annotatepdfseminars\event\reply_created
 * @covers     \mod_annotatepdfseminars\event\annotation_updated
 * @covers     \mod_annotatepdfseminars\event\annotation_deleted
 * @covers     \mod_annotatepdfseminars\event\reply_updated
 * @covers     \mod_annotatepdfseminars\event\reply_deleted
 * @covers     \mod_annotatepdfseminars\event\reaction_added
 * @covers     \mod_annotatepdfseminars\event\reaction_removed
 */
final class events_test extends \advanced_testcase {
    public function test_adding_an_annotation_logs_annotation_created(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($activity->cmid);
        $document = $generator->get_plugin_generator('mod_annotatepdfseminars')->create_document(['cmid' => $cm->id]);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);

        $sink = $this->redirectEvents();
        $id = (new annotations($cm, $document->id))->add_highlight(
            1,
            [['x' => 0.1, 'y' => 0.1, 'width' => 0.5, 'height' => 0.03]],
            'Week three',
            'A comment'
        );
        $events = $sink->get_events();
        $sink->close();

        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(annotation_created::class, $event);
        $this->assertEquals($id, $event->objectid);
        $this->assertEquals($student->id, $event->userid);
        $this->assertEquals($cm->context, $event->get_context());
        $this->assertEquals($document->id, $event->other['documentid']);
        $this->assertNotEmpty($event->get_description());
        $this->assertEquals(new \moodle_url(
            '/mod/annotatepdfseminars/document.php',
            ['id' => $cm->id, 'documentid' => $document->id]
        ), $event->get_url());
    }

    public function test_replying_logs_reply_created(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($activity->cmid);
        $plugingenerator = $generator->get_plugin_generator('mod_annotatepdfseminars');
        $document = $plugingenerator->create_document(['cmid' => $cm->id]);
        $annotationid = $plugingenerator->create_annotation(
            ['documentid' => $document->id, 'userid' => get_admin()->id, 'comment' => 'Start here.']
        );
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);

        $sink = $this->redirectEvents();
        $id = (new \mod_annotatepdfseminars\replies($cm, $annotationid))->add('Why?');
        $events = $sink->get_events();
        $sink->close();

        // Replying also notifies the Annotation's author, which logs its own event on some databases.
        $events = array_values(array_filter($events, fn($event) => $event instanceof reply_created));
        $this->assertCount(1, $events);
        $event = reset($events);
        $this->assertInstanceOf(reply_created::class, $event);
        $this->assertEquals($id, $event->objectid);
        $this->assertEquals($student->id, $event->userid);
        $this->assertEquals($cm->context, $event->get_context());
        $this->assertEquals($annotationid, $event->other['annotationid']);
        $this->assertEquals($document->id, $event->other['documentid']);
        $this->assertNotEmpty($event->get_description());
    }

    public function test_editing_and_deleting_log_events(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($activity->cmid);
        $document = $generator->get_plugin_generator('mod_annotatepdfseminars')->create_document(['cmid' => $cm->id]);
        $this->setUser($generator->create_and_enrol($course, 'student'));
        $annotations = new \mod_annotatepdfseminars\annotations($cm, $document->id);
        $annotationid = $annotations->add_area(1, ['x' => 0.1, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2], 'Mine.');
        $replies = new \mod_annotatepdfseminars\replies($cm, $annotationid);
        $replyid = $replies->add('My reply.');

        $sink = $this->redirectEvents();
        $annotations->edit($annotationid, 'Edited.');
        $replies->edit($replyid, 'Edited reply.');
        $replies->delete($replyid);
        $annotations->delete($annotationid);
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame(
            [annotation_updated::class, reply_updated::class, reply_deleted::class, annotation_deleted::class],
            array_map('get_class', $events)
        );
        $this->assertEquals([$annotationid, $replyid, $replyid, $annotationid], array_column(
            array_map(fn($event) => $event->get_data(), $events),
            'objectid'
        ));
        foreach ($events as $event) {
            $this->assertEquals($cm->context, $event->get_context());
            $this->assertEquals($document->id, $event->other['documentid']);
            $this->assertNotEmpty($event->get_description());
        }
    }

    public function test_reacting_logs_reaction_added_and_removed(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $course->id]);
        $cm = get_fast_modinfo($course)->get_cm($activity->cmid);
        $plugingenerator = $generator->get_plugin_generator('mod_annotatepdfseminars');
        $document = $plugingenerator->create_document(['cmid' => $cm->id]);
        $annotationid = $plugingenerator->create_annotation(
            ['documentid' => $document->id, 'userid' => get_admin()->id, 'comment' => 'Start here.']
        );
        $this->setUser($generator->create_and_enrol($course, 'student'));
        $reactions = new \mod_annotatepdfseminars\reactions($cm);

        $sink = $this->redirectEvents();
        $reactions->toggle(\mod_annotatepdfseminars\reactions::ANNOTATION, $annotationid, 'heart');
        $reactions->toggle(\mod_annotatepdfseminars\reactions::ANNOTATION, $annotationid, 'heart');
        $events = $sink->get_events();
        $sink->close();

        $this->assertSame([reaction_added::class, reaction_removed::class], array_map('get_class', $events));
        foreach ($events as $event) {
            $this->assertEquals($cm->context, $event->get_context());
            $this->assertSame('annotation', $event->other['posttype']);
            $this->assertEquals($annotationid, $event->other['postid']);
            $this->assertSame('heart', $event->other['reaction']);
            $this->assertNotEmpty($event->get_description());
        }
    }
}
