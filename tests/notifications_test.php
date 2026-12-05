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
 * Tests for notifying people when someone replies to them.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_annotatepdfseminars\replies
 */
final class notifications_test extends \advanced_testcase {
    /** @var \stdClass The course. */
    private \stdClass $course;

    /** @var \cm_info The Activity's course module. */
    private \cm_info $cm;

    /** @var \stdClass The Document. */
    private \stdClass $document;

    /** @var \stdClass The Annotation's author. */
    private \stdClass $bea;

    /** @var int Bea's Annotation. */
    private int $annotationid;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course();
        $activity = $generator->create_module('annotatepdfseminars', ['course' => $this->course->id]);
        $this->cm = get_fast_modinfo($this->course)->get_cm($activity->cmid);
        $plugingenerator = $generator->get_plugin_generator('mod_annotatepdfseminars');
        $this->document = $plugingenerator->create_document(['cmid' => $this->cm->id, 'title' => 'Chapter four']);
        $this->bea = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Bea', 'lastname' => 'Brown']);
        $this->annotationid = $plugingenerator->create_annotation(
            ['documentid' => $this->document->id, 'userid' => $this->bea->id, 'comment' => 'Why start here?']
        );
    }

    /**
     * Reply as someone, collecting the notifications sent.
     *
     * @param \stdClass $user Who replies.
     * @param string $comment The Reply.
     * @param int|null $parentid The Reply being responded to.
     * @return array The notifications sent, and the new Reply's id.
     */
    private function reply_as(\stdClass $user, string $comment, ?int $parentid = null): array {
        $this->setUser($user);
        $sink = $this->redirectMessages();
        $id = (new replies($this->cm, $this->annotationid))->add($comment, $parentid);
        $messages = $sink->get_messages();
        $sink->close();
        return [$messages, $id];
    }

    public function test_a_reply_to_an_annotation_notifies_its_author(): void {
        $sam = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Sam', 'lastname' => 'Smith']);

        [$messages] = $this->reply_as($sam, 'Because of the title.');

        $this->assertCount(1, $messages);
        $message = reset($messages);
        $this->assertEquals($this->bea->id, $message->useridto);
        $this->assertEquals($sam->id, $message->useridfrom);
        $this->assertSame('mod_annotatepdfseminars', $message->component);
        $this->assertSame('reply', $message->eventtype);
        $this->assertStringContainsString('Sam Smith replied to your annotation', $message->subject);
        $this->assertStringContainsString('Chapter four', $message->subject);
        $this->assertStringContainsString('Because of the title.', $message->fullmessage);
        $this->assertEquals((new \moodle_url('/mod/annotatepdfseminars/document.php', [
            'id' => $this->cm->id,
            'documentid' => $this->document->id,
            'annotationid' => $this->annotationid,
        ]))->out(false), $message->contexturl);
    }

    public function test_a_reply_to_a_reply_notifies_that_replys_author(): void {
        $sam = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Sam', 'lastname' => 'Smith']);
        $dee = $this->getDataGenerator()->create_and_enrol($this->course, 'student', ['firstname' => 'Dee', 'lastname' => 'Diaz']);
        [, $samsreply] = $this->reply_as($sam, 'Because of the title.');

        [$messages] = $this->reply_as($dee, 'Which title?', $samsreply);

        $this->assertCount(1, $messages);
        $message = reset($messages);
        $this->assertEquals($sam->id, $message->useridto);
        $this->assertStringContainsString('Dee Diaz replied to your reply', $message->subject);
    }

    public function test_no_one_is_notified_of_their_own_replies(): void {
        [$messages] = $this->reply_as($this->bea, 'Answering myself.');

        $this->assertSame([], $messages);
    }

    public function test_no_one_is_notified_about_a_deleted_post(): void {
        $sam = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        [, $samsreply] = $this->reply_as($sam, 'First.');
        $this->reply_as($this->bea, 'Keeps it as a placeholder.', $samsreply);
        $this->setUser($sam);
        (new replies($this->cm, $this->annotationid))->delete($samsreply);

        // Replying to the placeholder is refused, and replying to Bea's Annotation still reaches Bea alone.
        [$messages] = $this->reply_as($this->getDataGenerator()->create_and_enrol($this->course, 'student'), 'To Bea.');
        $this->assertSame([(int) $this->bea->id], array_map(fn($m) => (int) $m->useridto, $messages));
    }

    public function test_no_one_is_notified_once_they_cannot_see_the_activity(): void {
        $enrol = enrol_get_plugin('manual');
        $instance = array_values(enrol_get_instances($this->course->id, true))[0];
        $enrol->unenrol_user($instance, $this->bea->id);
        $sam = $this->getDataGenerator()->create_and_enrol($this->course, 'student');

        [$messages] = $this->reply_as($sam, 'Bea has left the course.');

        $this->assertSame([], $messages);
    }

    public function test_editing_a_reply_notifies_no_one(): void {
        $sam = $this->getDataGenerator()->create_and_enrol($this->course, 'student');
        [, $samsreply] = $this->reply_as($sam, 'First draft.');

        $sink = $this->redirectMessages();
        (new replies($this->cm, $this->annotationid))->edit($samsreply, 'Second draft.');
        $this->assertSame([], $sink->get_messages());
        $sink->close();
    }
}
