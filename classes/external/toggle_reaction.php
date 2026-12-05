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
use mod_annotatepdfseminars\reactions;

/**
 * Add the current user's Reaction to an Annotation or Reply, or remove it if they already hold it.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class toggle_reaction extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The Activity\'s course module id'),
            'posttype' => new external_value(PARAM_ALPHA, 'annotation or reply'),
            'postid' => new external_value(PARAM_INT, 'The Annotation\'s or Reply\'s id'),
            'reaction' => new external_value(PARAM_ALPHA, 'The Reaction type\'s key'),
        ]);
    }

    /**
     * Toggle the Reaction.
     *
     * @param int $cmid The Activity's course module id.
     * @param string $posttype annotation or reply.
     * @param int $postid The post's id.
     * @param string $reaction The Reaction type's key.
     * @return array Whether it was added, and the post's Chips afterwards.
     */
    public static function execute(int $cmid, string $posttype, int $postid, string $reaction): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid', 'posttype', 'postid', 'reaction'));
        [, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'annotatepdfseminars');
        self::validate_context($cm->context);
        require_capability('mod/annotatepdfseminars:view', $cm->context);

        $reactions = new reactions($cm);
        $added = $reactions->toggle($params['posttype'], $params['postid'], $params['reaction']);
        return [
            'added' => $added,
            'chips' => $reactions->chips($params['posttype'], [$params['postid']])[$params['postid']],
        ];
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'added' => new external_value(PARAM_BOOL, 'True if the Reaction was added, false if removed'),
            'chips' => get_annotations::chips_structure(),
        ]);
    }
}
