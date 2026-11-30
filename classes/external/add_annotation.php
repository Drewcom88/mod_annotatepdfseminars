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
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use mod_annotatepdfseminars\annotations;

/**
 * Add an Annotation, a Highlight or an Area, to a Document.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class add_annotation extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The Activity\'s course module id'),
            'documentid' => new external_value(PARAM_INT, 'The Document\'s id'),
            'kind' => new external_value(PARAM_ALPHA, 'highlight or area'),
            'page' => new external_value(PARAM_INT, 'The page number, from 1'),
            'rects' => new external_multiple_structure(get_annotations::rect_structure(), 'The mark\'s rectangles'),
            'quote' => new external_value(PARAM_RAW, 'The highlighted text, for a Highlight'),
            'comment' => new external_value(PARAM_RAW, 'The comment, as plain text'),
        ]);
    }

    /**
     * Add the current user's Annotation.
     *
     * @param int $cmid The Activity's course module id.
     * @param int $documentid The Document's id.
     * @param string $kind highlight or area.
     * @param int $page The page number.
     * @param array $rects The mark's rectangles; one for an Area.
     * @param string $quote The highlighted text, for a Highlight.
     * @param string $comment The comment.
     * @return array The new Annotation's id.
     */
    public static function execute(
        int $cmid,
        int $documentid,
        string $kind,
        int $page,
        array $rects,
        string $quote,
        string $comment
    ): array {
        $params = self::validate_parameters(self::execute_parameters(), compact(
            'cmid',
            'documentid',
            'kind',
            'page',
            'rects',
            'quote',
            'comment'
        ));
        [, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'annotatepdfseminars');
        self::validate_context($cm->context);
        require_capability('mod/annotatepdfseminars:view', $cm->context);

        $annotations = new annotations($cm, $params['documentid']);
        $id = match ($params['kind']) {
            annotations::HIGHLIGHT => $annotations->add_highlight($params['page'], $params['rects'], $params['quote'],
                $params['comment']),
            annotations::AREA => count($params['rects']) === 1
                ? $annotations->add_area($params['page'], $params['rects'][0], $params['comment'])
                : throw new \invalid_parameter_exception('An Area is one rectangle.'),
            default => throw new \invalid_parameter_exception('Unknown kind of Annotation.'),
        };
        return ['id' => $id];
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'id' => new external_value(PARAM_INT, 'The new Annotation\'s id'),
        ]);
    }
}
