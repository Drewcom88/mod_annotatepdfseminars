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

/**
 * Restore structure step for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Reads a Seminar reading Activity's structure from a backup.
 */
class restore_annotatepdfseminars_activity_structure_step extends restore_activity_structure_step {
    /**
     * Define the paths to process.
     *
     * @return restore_path_element[]
     */
    protected function define_structure() {
        $paths = [
            new restore_path_element('annotatepdfseminars', '/activity/annotatepdfseminars'),
            new restore_path_element('annotatepdfseminars_document', '/activity/annotatepdfseminars/documents/document'),
        ];
        if ($this->get_setting_value('userinfo')) {
            $paths[] = new restore_path_element(
                'annotatepdfseminars_annot',
                '/activity/annotatepdfseminars/documents/document/annotations/annotation'
            );
            $paths[] = new restore_path_element(
                'annotatepdfseminars_reply',
                '/activity/annotatepdfseminars/documents/document/annotations/annotation/replies/reply'
            );
            $paths[] = new restore_path_element(
                'annotatepdfseminars_annotationreaction',
                '/activity/annotatepdfseminars/documents/document/annotations/annotation/annotationreactions/annotationreaction'
            );
            $paths[] = new restore_path_element(
                'annotatepdfseminars_replyreaction',
                '/activity/annotatepdfseminars/documents/document/annotations/annotation/replies/reply/replyreactions/replyreaction'
            );
        }
        return $this->prepare_activity_structure($paths);
    }

    /**
     * Restore the Activity record.
     *
     * @param array $data The backed-up Activity.
     */
    protected function process_annotatepdfseminars($data) {
        global $DB;

        $data = (object) $data;
        $data->course = $this->get_courseid();
        $data->timeclose = $this->apply_date_offset($data->timeclose);
        $newid = $DB->insert_record('annotatepdfseminars', $data);
        $this->apply_activity_instance($newid);
    }

    /**
     * Restore a Document.
     *
     * @param array $data The backed-up Document.
     */
    protected function process_annotatepdfseminars_document($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->activityid = $this->get_new_parentid('annotatepdfseminars');
        $newid = $DB->insert_record('annotatepdfseminars_document', $data);
        $this->set_mapping('annotatepdfseminars_document', $oldid, $newid, true);
    }

    /**
     * Restore an Annotation, if its author is restored too.
     *
     * @param array $data The backed-up Annotation.
     */
    protected function process_annotatepdfseminars_annot($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->documentid = $this->get_new_parentid('annotatepdfseminars_document');
        // A placeholder has no author; anything else is restored only with its author.
        $data->userid = empty($data->deleted) ? $this->get_mappingid('user', $data->userid) : 0;
        if (empty($data->deleted) && !$data->userid) {
            return;
        }
        $newid = $DB->insert_record('annotatepdfseminars_annot', $data);
        $this->set_mapping('annotatepdfseminars_annot', $oldid, $newid);
    }

    /**
     * Restore a Reply, if its author and the Reply it responds to are restored too.
     *
     * @param array $data The backed-up Reply.
     */
    protected function process_annotatepdfseminars_reply($data) {
        global $DB;

        $data = (object) $data;
        $oldid = $data->id;
        $data->annotationid = $this->get_new_parentid('annotatepdfseminars_annot');
        $data->userid = empty($data->deleted) ? $this->get_mappingid('user', $data->userid) : 0;
        if (!$data->annotationid || (empty($data->deleted) && !$data->userid)) {
            return;
        }
        if ($data->parentid) {
            $data->parentid = $this->get_mappingid('annotatepdfseminars_reply', $data->parentid);
            if (!$data->parentid) {
                return;
            }
        } else {
            $data->parentid = null;
        }
        $newid = $DB->insert_record('annotatepdfseminars_reply', $data);
        $this->set_mapping('annotatepdfseminars_reply', $oldid, $newid);
    }

    /**
     * Restore a Reaction on an Annotation.
     *
     * @param array $data The backed-up Reaction.
     */
    protected function process_annotatepdfseminars_annotationreaction($data) {
        $this->restore_reaction((object) $data, 'annotation', $this->get_new_parentid('annotatepdfseminars_annot'));
    }

    /**
     * Restore a Reaction on a Reply.
     *
     * @param array $data The backed-up Reaction.
     */
    protected function process_annotatepdfseminars_replyreaction($data) {
        $this->restore_reaction((object) $data, 'reply', $this->get_new_parentid('annotatepdfseminars_reply'));
    }

    /**
     * Restore a Reaction, if its post and its Reactor are restored too.
     *
     * @param stdClass $data The backed-up Reaction.
     * @param string $posttype annotation or reply.
     * @param int|null $postid The restored post's id.
     */
    private function restore_reaction(stdClass $data, string $posttype, ?int $postid): void {
        global $DB;

        $userid = $this->get_mappingid('user', $data->userid);
        if (!$postid || !$userid) {
            return;
        }
        $DB->insert_record('annotatepdfseminars_react', (object) [
            'posttype' => $posttype,
            'postid' => $postid,
            'userid' => $userid,
            'reaction' => $data->reaction,
            'timecreated' => $data->timecreated,
        ]);
    }

    /**
     * Restore files once the Activity and its Documents exist.
     */
    protected function after_execute() {
        $this->add_related_files('mod_annotatepdfseminars', 'intro', null);
        $this->add_related_files(
            'mod_annotatepdfseminars',
            \mod_annotatepdfseminars\documents::FILEAREA,
            'annotatepdfseminars_document'
        );
    }
}
