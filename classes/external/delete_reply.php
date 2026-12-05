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


namespace mod_annotatepdfseminars\external;

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use mod_annotatepdfseminars\replies;

/**
 * Delete a Reply: the current user's own, or anyone's with permission.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delete_reply extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The Activity\'s course module id'),
            'replyid' => new external_value(PARAM_INT, 'The Reply\'s id'),
        ]);
    }

    /**
     * Delete the Reply.
     *
     * @param int $cmid The Activity's course module id.
     * @param int $replyid The Reply's id.
     * @return array An empty result.
     */
    public static function execute(int $cmid, int $replyid): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid', 'replyid'));
        [, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'annotatepdfseminars');
        self::validate_context($cm->context);
        require_capability('mod/annotatepdfseminars:view', $cm->context);

        replies::containing($cm, $params['replyid'])->delete($params['replyid']);
        return [];
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([]);
    }
}
