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

/**
 * Someone deleted a Document that no one had annotated.
 *
 * @property-read array $other {
 *      - string title: The Document's title.
 * }
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class document_deleted extends \core\event\base {
    /**
     * Set the event's basic properties.
     */
    protected function init() {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_TEACHING;
        $this->data['objecttable'] = 'annotatepdfseminars_document';
    }

    /**
     * The event's name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventdocumentdeleted', 'annotatepdfseminars');
    }

    /**
     * Describe what happened.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' deleted the document with id '{$this->objectid}' " .
            "from the course module with id '{$this->contextinstanceid}'.";
    }

    /**
     * Where the Activity's remaining Documents are listed.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url('/mod/annotatepdfseminars/view.php', ['id' => $this->contextinstanceid]);
    }

    /**
     * Check the event's data.
     *
     * @throws \coding_exception If the title is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['title'])) {
            throw new \coding_exception('The title must be set in other.');
        }
    }

    /**
     * Describe how to map this event's object when restoring logs.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'annotatepdfseminars_document', 'restore' => 'annotatepdfseminars_document'];
    }

    /**
     * Other data needs no mapping on restore.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
