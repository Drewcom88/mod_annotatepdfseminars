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
 * Backup task for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/mod/annotatepdfseminars/backup/moodle2/backup_annotatepdfseminars_stepslib.php');

/**
 * Backs up one Seminar reading Activity.
 */
class backup_annotatepdfseminars_activity_task extends backup_activity_task {
    /**
     * No settings beyond the standard ones.
     */
    protected function define_my_settings() {
    }

    /**
     * Add the step that writes the Activity's structure.
     */
    protected function define_my_steps() {
        $this->add_step(new backup_annotatepdfseminars_activity_structure_step(
            'annotatepdfseminars_structure',
            'annotatepdfseminars.xml'
        ));
    }

    /**
     * Encode links to this module's pages so they survive restore.
     *
     * @param string $content The content to encode.
     * @return string The encoded content.
     */
    public static function encode_content_links($content) {
        global $CFG;

        $base = preg_quote($CFG->wwwroot, '/');
        $content = preg_replace(
            "/(" . $base . "\/mod\/annotatepdfseminars\/index.php\?id\=)([0-9]+)/",
            '$@ANNOTATEPDFSEMINARSINDEX*$2@$',
            $content
        );
        $content = preg_replace(
            "/(" . $base . "\/mod\/annotatepdfseminars\/view.php\?id\=)([0-9]+)/",
            '$@ANNOTATEPDFSEMINARSVIEWBYID*$2@$',
            $content
        );
        return $content;
    }
}
