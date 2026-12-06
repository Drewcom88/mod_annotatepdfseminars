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
 * Tests for closing an Activity to further discussion.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\annotations
 * @covers     \mod_annotatepdfseminars\replies
 * @covers     \mod_annotatepdfseminars\reactions
 */
final class closing_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \stdClass The Activity record. */
    private \stdClass $activity;

    /** @var \stdClass The Document. */
    private \stdClass $document;

    /** @var \stdClass A Student who has posted. */
    private \stdClass $sam;

    /** @var int Sam's Annotation. */
    private int $annotationid;

    /** @var int Sam's Reply. */
    private int $replyid;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $this->activity = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $plugingenerator = $generator->get_plugin_generator('mod_annotatepdfseminars');
        $this->document = $plugingenerator->create_document(['cmid' => $this->activity->cmid]);
        $this->sam = $generator->create_and_enrol($this->course, 'student');
        $this->annotationid = $plugingenerator->create_annotation(
            ['documentid' => $this->document->id, 'userid' => $this->sam->id, 'comment' => 'Before the close.']
        );
        $this->replyid = $plugingenerator->create_reply(
            ['annotationid' => $this->annotationid, 'userid' => $this->sam->id, 'comment' => 'Also before.']
        );
    }

    /**
     * Set the Activity's closing date, and fetch its course module afresh.
     *
     * @param int $timeclose The closing date, or 0 for none.
     * @return \cm_info
     */
    private function close_at(int $timeclose): \cm_info {
        global $DB;
        $DB->set_field('annotatepdfseminars', 'timeclose', $timeclose, ['id' => $this->activity->id]);
        rebuild_course_cache($this->course->id, true);
        return get_fast_modinfo($this->course)->get_cm($this->activity->cmid);
    }

    /**
     * Every change a Student might try, by name.
     *
     * @param \cm_info $cm The Activity's course module.
     * @return callable[]
     */
    private function changes(\cm_info $cm): array {
        $box = ['x' => 0.1, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2];
        return [
            'add an annotation' => fn() => (new annotations($cm, $this->document->id))->add_area(1, $box, 'After.'),
            'edit an annotation' => fn() => (new annotations($cm, $this->document->id))->edit($this->annotationid, 'After.'),
            'add a reply' => fn() => (new replies($cm, $this->annotationid))->add('After.'),
            'edit a reply' => fn() => (new replies($cm, $this->annotationid))->edit($this->replyid, 'After.'),
            'delete a reply' => fn() => (new replies($cm, $this->annotationid))->delete($this->replyid),
            'delete an annotation' => fn() => (new annotations($cm, $this->document->id))->delete($this->annotationid),
            'react' => fn() => (new reactions($cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'heart'),
        ];
    }

    public function test_after_the_closing_date_students_can_change_nothing_but_still_read_everything(): void {
        $cm = $this->close_at(time() - DAYSECS);
        $this->setUser($this->sam);

        foreach ($this->changes($cm) as $name => $change) {
            try {
                $change();
                $this->fail("A student could {$name} after the closing date.");
            } catch (\moodle_exception $e) {
                $this->assertSame('activityclosed', $e->errorcode, $name);
            }
        }
        $this->assertCount(1, (new annotations($cm, $this->document->id))->list());
        $this->assertCount(1, (new replies($cm, $this->annotationid))->list());
    }

    public function test_after_the_closing_date_teachers_can_still_delete(): void {
        $cm = $this->close_at(time() - DAYSECS);
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));

        (new replies($cm, $this->annotationid))->delete($this->replyid);
        (new annotations($cm, $this->document->id))->delete($this->annotationid);

        $this->assertSame([], (new annotations($cm, $this->document->id))->list());
        try {
            (new reactions($cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'heart');
            $this->fail('A teacher reacted after the closing date.');
        } catch (\moodle_exception $e) {
            $this->assertSame('activityclosed', $e->errorcode);
        }
    }

    public function test_before_the_closing_date_or_without_one_everything_is_open(): void {
        foreach ([time() + DAYSECS, 0] as $timeclose) {
            $cm = $this->close_at($timeclose);
            $this->setUser($this->sam);
            $replyid = (new replies($cm, $this->annotationid))->add('Still open.');
            (new replies($cm, $this->annotationid))->delete($replyid);
            $this->assertTrue((new reactions($cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'tick'));
            $this->assertFalse((new reactions($cm))->toggle(reactions::ANNOTATION, $this->annotationid, 'tick'));
        }
    }
}
