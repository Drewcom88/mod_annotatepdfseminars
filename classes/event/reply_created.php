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
 * Someone replied to an Annotation or to a Reply.
 *
 * @property-read array $other {
 *      - int annotationid: The Annotation whose thread the Reply is in.
 *      - int documentid: The Annotation's Document.
 * }
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reply_created extends \core\event\base {
    /**
     * Set the event's basic properties.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = \mod_annotatepdfseminars\replies::TABLE;
    }

    /**
     * The event's name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventreplycreated', 'annotatepdfseminars');
    }

    /**
     * Describe what happened.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' added the reply with id '{$this->objectid}' " .
            "to the thread of the annotation with id '{$this->other['annotationid']}' " .
            "in the course module with id '{$this->contextinstanceid}'.";
    }

    /**
     * Where the Reply can be seen.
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
     * @throws \coding_exception If the Annotation or Document is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['annotationid'], $this->other['documentid'])) {
            throw new \coding_exception('The annotationid and documentid must be set in other.');
        }
    }

    /**
     * Describe how to map this event's object when restoring logs.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => \mod_annotatepdfseminars\replies::TABLE, 'restore' => 'annotatepdfseminars_reply'];
    }

    /**
     * Describe how to map this event's other data when restoring logs.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return [
            'annotationid' => ['db' => 'annotatepdfseminars_annot', 'restore' => 'annotatepdfseminars_annot'],
            'documentid' => ['db' => 'annotatepdfseminars_document', 'restore' => 'annotatepdfseminars_document'],
        ];
    }
}
