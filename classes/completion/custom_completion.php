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

declare(strict_types=1);

namespace mod_annotatepdfseminars\completion;

use core_completion\activity_custom_completion;

/**
 * Completing a Seminar reading by writing a number of Replies.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class custom_completion extends activity_custom_completion {
    /**
     * Whether the person has written enough Replies that still stand.
     *
     * @param string $rule The completion rule.
     * @return int COMPLETION_COMPLETE or COMPLETION_INCOMPLETE.
     */
    public function get_state(string $rule): int {
        global $DB;

        $this->validate_rule($rule);
        $required = (int) ($this->cm->customdata['customcompletionrules']['completionreplies'] ?? 0);
        $written = $DB->count_records_sql(
            "SELECT COUNT(1)
               FROM {annotatepdfseminars_reply} r
               JOIN {annotatepdfseminars_annot} a ON a.id = r.annotationid
               JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
              WHERE d.activityid = :activityid AND r.userid = :userid AND r.deleted = 0",
            ['activityid' => $this->cm->instance, 'userid' => $this->userid]
        );
        return $written >= $required ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE;
    }

    /**
     * The completion rules this module defines.
     *
     * @return string[]
     */
    public static function get_defined_custom_rules(): array {
        return ['completionreplies'];
    }

    /**
     * Describe each rule for people working towards it.
     *
     * @return array
     */
    public function get_custom_rule_descriptions(): array {
        $required = $this->cm->customdata['customcompletionrules']['completionreplies'] ?? 0;
        return ['completionreplies' => get_string('completiondetail:replies', 'annotatepdfseminars', $required)];
    }

    /**
     * The order completion conditions are shown in.
     *
     * @return string[]
     */
    public function get_sort_order(): array {
        return ['completionview', 'completionreplies'];
    }
}
