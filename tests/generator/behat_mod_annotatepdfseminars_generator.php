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
 * Behat data generator for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_mod_annotatepdfseminars_generator extends behat_generator_base {
    /**
     * The entities this generator can create.
     *
     * @return array
     */
    protected function get_creatable_entities(): array {
        return [
            'documents' => [
                'singular' => 'document',
                'datagenerator' => 'document',
                'required' => ['activity'],
                'switchids' => ['activity' => 'cmid'],
            ],
            'annotations' => [
                'singular' => 'annotation',
                'datagenerator' => 'annotation',
                'required' => ['document', 'user', 'comment'],
                'switchids' => ['document' => 'documentid', 'user' => 'userid'],
            ],
            'reactions' => [
                'singular' => 'reaction',
                'datagenerator' => 'reaction',
                'required' => ['annotation', 'user', 'reaction'],
                'switchids' => ['annotation' => 'annotationid', 'user' => 'userid'],
            ],
            'replies' => [
                'singular' => 'reply',
                'datagenerator' => 'reply',
                'required' => ['annotation', 'user', 'comment'],
                'switchids' => ['annotation' => 'annotationid', 'user' => 'userid'],
            ],
        ];
    }

    /**
     * Find a Seminar reading Activity's course module id by its name.
     *
     * @param string $name The Activity's name.
     * @return int The course module id.
     */
    protected function get_activity_id(string $name): int {
        global $DB;

        $cmid = $DB->get_field_sql(
            "SELECT cm.id
               FROM {course_modules} cm
               JOIN {modules} m ON m.id = cm.module AND m.name = 'annotatepdfseminars'
               JOIN {annotatepdfseminars} a ON a.id = cm.instance
              WHERE a.name = :name",
            ['name' => $name]
        );
        if (!$cmid) {
            throw new Exception("There is no Seminar reading called '{$name}'.");
        }
        return (int) $cmid;
    }

    /**
     * Find a Document's id by its title.
     *
     * @param string $title The Document's title.
     * @return int The Document's id.
     */
    protected function get_document_id(string $title): int {
        global $DB;

        $id = $DB->get_field('annotatepdfseminars_document', 'id', ['title' => $title]);
        if (!$id) {
            throw new Exception("There is no Document called '{$title}'.");
        }
        return (int) $id;
    }

    /**
     * Find an Annotation's id by its comment.
     *
     * @param string $comment The Annotation's comment.
     * @return int The Annotation's id.
     */
    protected function get_annotation_id(string $comment): int {
        global $DB;

        $id = $DB->get_field_select('annotatepdfseminars_annot', 'id', $DB->sql_compare_text('comment') . ' = ?', [$comment]);
        if (!$id) {
            throw new Exception("There is no Annotation with the comment '{$comment}'.");
        }
        return (int) $id;
    }
}
