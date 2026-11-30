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
            ['name', 'intro', 'introformat', 'timeclose', 'timecreated', 'timemodified']
        );

        $activity->set_source_table('annotatepdfseminars', ['id' => backup::VAR_ACTIVITYID]);
        $activity->annotate_files('mod_annotatepdfseminars', 'intro', null);

        return $this->prepare_activity_structure($activity);
    }
}
