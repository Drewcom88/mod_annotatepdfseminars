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

namespace mod_annotatepdfseminars\completion;

use mod_annotatepdfseminars\annotations;
use mod_annotatepdfseminars\replies;

/**
 * Tests for completing an Activity by writing Replies.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\completion\custom_completion
 */
final class custom_completion_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \cm_info The Activity's course module, requiring two Replies. */
    private \cm_info $cm;

    /** @var \stdClass The Document. */
    private \stdClass $document;

    /** @var int An Annotation by someone else, to reply to. */
    private int $annotationid;

    /** @var \stdClass The Student whose completion is tested. */
    private \stdClass $sam;

    protected function setUp(): void {
        global $CFG;
        require_once($CFG->libdir . '/completionlib.php');
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['enablecompletion' => 1]);
        $activity = $generator->create_module('annotatepdfseminars', [
            'course' => $this->course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionreplies' => 2,
        ]);
        $this->cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $plugingenerator = $generator->get_plugin_generator('mod_annotatepdfseminars');
        $this->document = $plugingenerator->create_document(['cmid' => $this->cm->id]);
        $bea = $generator->create_and_enrol($this->course, 'student');
        $this->annotationid = $plugingenerator->create_annotation(
            ['documentid' => $this->document->id, 'userid' => $bea->id, 'comment' => 'Why start here?']
        );
        $this->sam = $generator->create_and_enrol($this->course, 'student');
        $this->setUser($this->sam);
    }

    /**
     * Sam's completion state for the Activity, as Moodle records it.
     *
     * @return int A COMPLETION_ constant.
     */
    private function state(): int {
        $completion = new \completion_info($this->course);
        return (int) $completion->get_data(get_fast_modinfo($this->course)->get_cm($this->cm->id), false, $this->sam->id)
            ->completionstate;
    }

    public function test_writing_enough_replies_completes_and_deleting_one_undoes_it(): void {
        $replies = new replies($this->cm, $this->annotationid);
        $replies->add('First.');
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state());

        $second = $replies->add('Second.');
        $this->assertSame(COMPLETION_COMPLETE, $this->state());

        $replies->delete($second);
        $this->assertSame(COMPLETION_INCOMPLETE, $this->state());
    }

    public function test_annotations_and_replies_in_other_activities_do_not_count(): void {
        $box = ['x' => 0.1, 'y' => 0.1, 'width' => 0.2, 'height' => 0.2];
        (new annotations($this->cm, $this->document->id))->add_area(1, $box, 'My own annotation.');
        (new annotations($this->cm, $this->document->id))->add_area(1, $box, 'And another.');

        $generator = $this->getDataGenerator();
        $other = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $othercm = get_fast_modinfo($this->course)->get_cm($other->cmid);
        $plugingenerator = $generator->get_plugin_generator('mod_annotatepdfseminars');
        $otherdocument = $plugingenerator->create_document(['cmid' => $othercm->id]);
        $otherannotation = $plugingenerator->create_annotation(
            ['documentid' => $otherdocument->id, 'userid' => get_admin()->id, 'comment' => 'Elsewhere.']
        );
        (new replies($othercm, $otherannotation))->add('One elsewhere.');
        (new replies($othercm, $otherannotation))->add('Two elsewhere.');

        $rule = new custom_completion(get_fast_modinfo($this->course)->get_cm($this->cm->id), (int) $this->sam->id);
        $this->assertSame(COMPLETION_INCOMPLETE, $rule->get_state('completionreplies'));
    }
}
