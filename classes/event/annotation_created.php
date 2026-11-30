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
 * Someone added an Annotation to a Document.
 *
 * @property-read array $other {
 *      - int documentid: The annotated Document.
 * }
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class annotation_created extends \core\event\base {
    /**
     * Set the event's basic properties.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = \mod_annotatepdfseminars\annotations::TABLE;
    }

    /**
     * The event's name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventannotationcreated', 'annotatepdfseminars');
    }

    /**
     * Describe what happened.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' added the annotation with id '{$this->objectid}' " .
            "to the document with id '{$this->other['documentid']}' in the course module with id '{$this->contextinstanceid}'.";
    }

    /**
     * Where the Annotation can be seen.
     *
     * @return \moodle_url
     */
    public function get_url() {
        return new \moodle_url(
            '/mod/annotatepdfseminars/document.php',
            ['id' => $this->contextinstanceid, 'documentid' => $this->other['documentid']]
        );
    }

    /**
     * Check the event's data.
     *
     * @throws \coding_exception If the Document is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['documentid'])) {
            throw new \coding_exception('The documentid must be set in other.');
        }
    }

    /**
     * Describe how to map this event's object when restoring logs.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => \mod_annotatepdfseminars\annotations::TABLE, 'restore' => 'annotatepdfseminars_annot'];
    }

    /**
     * Describe how to map this event's other data when restoring logs.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return ['documentid' => ['db' => 'annotatepdfseminars_document', 'restore' => 'annotatepdfseminars_document']];
    }
}
