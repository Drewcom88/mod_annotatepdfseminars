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


namespace mod_annotatepdfseminars;

/**
 * An Activity's Closing date: after it, no one adds, edits or reacts, and only Teachers delete.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class closing {
    /**
     * When an Activity closes.
     *
     * @param \cm_info $cm The Activity's course module.
     * @return int The Closing date, or 0 if it never closes.
     */
    public static function time(\cm_info $cm): int {
        global $DB;

        return (int) $DB->get_field('annotatepdfseminars', 'timeclose', ['id' => $cm->instance], MUST_EXIST);
    }

    /**
     * Whether an Activity has closed.
     *
     * @param \cm_info $cm The Activity's course module.
     * @return bool
     */
    public static function is_closed(\cm_info $cm): bool {
        $timeclose = self::time($cm);
        return $timeclose > 0 && time() >= $timeclose;
    }

    /**
     * Refuse a change to the discussion once the Activity has closed.
     *
     * @param \cm_info $cm The Activity's course module.
     * @throws \moodle_exception If it has closed.
     */
    public static function require_open(\cm_info $cm): void {
        if (self::is_closed($cm)) {
            throw new \moodle_exception('activityclosed', 'annotatepdfseminars', '', userdate(self::time($cm)));
        }
    }

    /**
     * Refuse a deletion once the Activity has closed, unless the current user may delete anyone's posts.
     *
     * @param \cm_info $cm The Activity's course module.
     * @throws \moodle_exception If it has closed and they may not.
     */
    public static function require_open_for_deleting(\cm_info $cm): void {
        if (!has_capability('mod/annotatepdfseminars:deleteany', $cm->context)) {
            self::require_open($cm);
        }
    }
}
