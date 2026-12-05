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
 * Someone removed a Reaction from an Annotation or Reply.
 *
 * @property-read array $other {
 *      - string posttype: annotation or reply.
 *      - int postid: The Annotation's or Reply's id.
 *      - int documentid: The Document the post is on.
 *      - string reaction: The Reaction type's key.
 * }
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reaction_removed extends \core\event\base {
    /**
     * Set the event's basic properties.
     */
    protected function init() {
        $this->data['crud'] = 'd';
        $this->data['edulevel'] = self::LEVEL_PARTICIPATING;
        $this->data['objecttable'] = \mod_annotatepdfseminars\reactions::TABLE;
    }

    /**
     * The event's name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('eventreactionremoved', 'annotatepdfseminars');
    }

    /**
     * Describe what happened.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' removed the '{$this->other['reaction']}' reaction from the " .
            "{$this->other['posttype']} with id '{$this->other['postid']}' " .
            "in the course module with id '{$this->contextinstanceid}'.";
    }

    /**
     * Where the post can be seen.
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
     * @throws \coding_exception If something is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['posttype', 'postid', 'documentid', 'reaction'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
    }

    /**
     * Reactions are not mapped on restore.
     *
     * @return int
     */
    public static function get_objectid_mapping() {
        return self::NOT_MAPPED;
    }

    /**
     * Other data is not mapped on restore: the post may be an Annotation or a Reply.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
