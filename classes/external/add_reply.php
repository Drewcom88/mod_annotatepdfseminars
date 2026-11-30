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
 * Reply to an Annotation, or to a Reply in its thread.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class add_reply extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The Activity\'s course module id'),
            'annotationid' => new external_value(PARAM_INT, 'The Annotation whose thread to reply in'),
            'comment' => new external_value(PARAM_RAW, 'The comment, as plain text'),
            'parentid' => new external_value(PARAM_INT, 'The Reply being responded to, or 0 to reply to the Annotation'),
        ]);
    }

    /**
     * Add the current user's Reply.
     *
     * @param int $cmid The Activity's course module id.
     * @param int $annotationid The Annotation's id.
     * @param string $comment The comment.
     * @param int $parentid The Reply being responded to, or 0.
     * @return array The new Reply's id.
     */
    public static function execute(int $cmid, int $annotationid, string $comment, int $parentid): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid', 'annotationid', 'comment', 'parentid'));
        [, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'annotatepdfseminars');
        self::validate_context($cm->context);
        require_capability('mod/annotatepdfseminars:view', $cm->context);

        $replies = new replies($cm, $params['annotationid']);
        return ['id' => $replies->add($params['comment'], $params['parentid'] ?: null)];
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'The new Reply\'s id'),
        ]);
    }
}
