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
 * Restore task for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/annotatepdfseminars/backup/moodle2/restore_annotatepdfseminars_stepslib.php');

/**
 * Restores one Seminar reading Activity.
 */
class restore_annotatepdfseminars_activity_task extends restore_activity_task {
    /**
     * No settings beyond the standard ones.
     */
    protected function define_my_settings() {
    }

    /**
     * Add the step that reads the Activity's structure.
     */
    protected function define_my_steps() {
        $this->add_step(new restore_annotatepdfseminars_activity_structure_step(
            'annotatepdfseminars_structure',
            'annotatepdfseminars.xml'
        ));
    }

    /**
     * Content in this module that may contain encoded links.
     *
     * @return restore_decode_content[]
     */
    public static function define_decode_contents() {
        return [new restore_decode_content('annotatepdfseminars', ['intro'], 'annotatepdfseminars')];
    }

    /**
     * Rules for decoding this module's encoded links.
     *
     * @return restore_decode_rule[]
     */
    public static function define_decode_rules() {
        return [
            new restore_decode_rule('ANNOTATEPDFSEMINARSVIEWBYID', '/mod/annotatepdfseminars/view.php?id=$1', 'course_module'),
            new restore_decode_rule('ANNOTATEPDFSEMINARSINDEX', '/mod/annotatepdfseminars/index.php?id=$1', 'course'),
        ];
    }

    /**
     * Rules for restoring this module's log entries.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules() {
        return [
            new restore_log_rule('annotatepdfseminars', 'add', 'view.php?id={course_module}', '{annotatepdfseminars}'),
            new restore_log_rule('annotatepdfseminars', 'update', 'view.php?id={course_module}', '{annotatepdfseminars}'),
            new restore_log_rule('annotatepdfseminars', 'view', 'view.php?id={course_module}', '{annotatepdfseminars}'),
        ];
    }

    /**
     * Rules for restoring this module's course-level log entries.
     *
     * @return restore_log_rule[]
     */
    public static function define_restore_log_rules_for_course() {
        return [
            new restore_log_rule('annotatepdfseminars', 'view all', 'index.php?id={course}', null),
        ];
    }
}
