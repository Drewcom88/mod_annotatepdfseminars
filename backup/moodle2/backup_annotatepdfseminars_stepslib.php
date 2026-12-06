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
 * Backup structure step for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Describes the structure of a Seminar reading Activity in a backup.
 */
class backup_annotatepdfseminars_activity_structure_step extends backup_activity_structure_step {
    /**
     * Define the backup structure.
     *
     * @return backup_nested_element
     */
    protected function define_structure() {
        $activity = new backup_nested_element(
            'annotatepdfseminars',
            ['id'],
            ['name', 'intro', 'introformat', 'timeclose', 'completionreplies', 'timecreated', 'timemodified']
        );

        $documents = new backup_nested_element('documents');
        $document = new backup_nested_element('document', ['id'], ['title', 'sortorder', 'hidden', 'timecreated', 'timemodified']);
        $annotations = new backup_nested_element('annotations');
        $annotation = new backup_nested_element(
            'annotation',
            ['id'],
            ['userid', 'kind', 'page', 'rects', 'quote', 'comment', 'deleted', 'timeedited', 'timecreated', 'timemodified']
        );
        $replies = new backup_nested_element('replies');
        $reply = new backup_nested_element('reply', ['id'], [
            'parentid', 'userid', 'comment', 'deleted', 'timeedited', 'timecreated', 'timemodified',
        ]);
        $annotationreactions = new backup_nested_element('annotationreactions');
        $annotationreaction = new backup_nested_element('annotationreaction', ['id'], ['userid', 'reaction', 'timecreated']);
        $replyreactions = new backup_nested_element('replyreactions');
        $replyreaction = new backup_nested_element('replyreaction', ['id'], ['userid', 'reaction', 'timecreated']);
        $activity->add_child($documents);
        $documents->add_child($document);
        $document->add_child($annotations);
        $annotations->add_child($annotation);
        $annotation->add_child($replies);
        $replies->add_child($reply);
        $annotation->add_child($annotationreactions);
        $annotationreactions->add_child($annotationreaction);
        $reply->add_child($replyreactions);
        $replyreactions->add_child($replyreaction);

        $activity->set_source_table('annotatepdfseminars', ['id' => backup::VAR_ACTIVITYID]);
        $document->set_source_table('annotatepdfseminars_document', ['activityid' => backup::VAR_PARENTID], 'sortorder, id');

        if ($this->get_setting_value('userinfo')) {
            $annotation->set_source_table('annotatepdfseminars_annot', ['documentid' => backup::VAR_PARENTID], 'id');
        }
        if ($this->get_setting_value('userinfo')) {
            // Oldest first, so a Reply is always restored after the Reply it responds to.
            $reply->set_source_table('annotatepdfseminars_reply', ['annotationid' => backup::VAR_PARENTID], 'id');
        }
        if ($this->get_setting_value('userinfo')) {
            $annotationreaction->set_source_table(
                'annotatepdfseminars_react',
                ['posttype' => backup_helper::is_sqlparam('annotation'), 'postid' => backup::VAR_PARENTID],
                'id'
            );
            $replyreaction->set_source_table(
                'annotatepdfseminars_react',
                ['posttype' => backup_helper::is_sqlparam('reply'), 'postid' => backup::VAR_PARENTID],
                'id'
            );
        }
        $annotation->annotate_ids('user', 'userid');
        $reply->annotate_ids('user', 'userid');
        $annotationreaction->annotate_ids('user', 'userid');
        $replyreaction->annotate_ids('user', 'userid');

        $activity->annotate_files('mod_annotatepdfseminars', 'intro', null);
        $document->annotate_files('mod_annotatepdfseminars', \mod_annotatepdfseminars\documents::FILEAREA, 'id');

        return $this->prepare_activity_structure($activity);
    }
}
