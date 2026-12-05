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
use mod_annotatepdfseminars\reactions;
use mod_annotatepdfseminars\replies;

/**
 * Get the Annotations on a Document, as the current user sees them.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class get_annotations extends external_api {
    /**
     * Describe the parameters.
     *
     * @return external_function_parameters
     */
    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters([
            'cmid' => new external_value(PARAM_INT, 'The Activity\'s course module id'),
            'documentid' => new external_value(PARAM_INT, 'The Document\'s id'),
        ]);
    }

    /**
     * List the Document's Annotations.
     *
     * @param int $cmid The Activity's course module id.
     * @param int $documentid The Document's id.
     * @return array The Annotations.
     */
    public static function execute(int $cmid, int $documentid): array {
        $params = self::validate_parameters(self::execute_parameters(), compact('cmid', 'documentid'));
        [, $cm] = get_course_and_cm_from_cmid($params['cmid'], 'annotatepdfseminars');
        self::validate_context($cm->context);
        require_capability('mod/annotatepdfseminars:view', $cm->context);

        $listed = (new annotations($cm, $params['documentid']))->list();
        $threads = [];
        foreach ($listed as $annotation) {
            $threads[$annotation->id] = (new replies($cm, $annotation->id))->list();
        }
        $reactions = new reactions($cm);
        $annotationchips = $reactions->chips(reactions::ANNOTATION, array_column($listed, 'id'));
        $replychips = $reactions->chips(reactions::REPLY, array_column(array_merge([], ...array_values($threads)), 'id'));

        return ['annotations' => array_map(fn(\stdClass $annotation) => (array) $annotation + [
            'reactions' => $annotationchips[$annotation->id],
            'replies' => array_map(
                fn(\stdClass $reply) => (array) $reply + ['reactions' => $replychips[$reply->id]],
                $threads[$annotation->id]
            ),
        ], $listed)];
    }

    /**
     * Describe one rectangle of a mark.
     *
     * @return external_single_structure
     */
    public static function rect_structure(): external_single_structure {
        return new external_single_structure([
            'x' => new external_value(PARAM_FLOAT, 'Left edge, as a fraction of the page\'s width'),
            'y' => new external_value(PARAM_FLOAT, 'Top edge, as a fraction of the page\'s height'),
            'width' => new external_value(PARAM_FLOAT, 'Width, as a fraction of the page\'s width'),
            'height' => new external_value(PARAM_FLOAT, 'Height, as a fraction of the page\'s height'),
        ]);
    }

    /**
     * Describe a post's Chips.
     *
     * @return external_multiple_structure
     */
    public static function chips_structure(): external_multiple_structure {
        return new external_multiple_structure(new external_single_structure([
            'type' => new external_value(PARAM_ALPHA, 'The Reaction type\'s key'),
            'count' => new external_value(PARAM_INT, 'How many people reacted with it'),
            'reacted' => new external_value(PARAM_BOOL, 'Whether the current user did'),
            'description' => new external_value(PARAM_TEXT, 'Who reacted, as far as the current user may see'),
        ]), 'The post\'s Chips, in the fixed order');
    }

    /**
     * Describe the result.
     *
     * @return external_single_structure
     */
    public static function execute_returns(): external_single_structure {
        return new external_single_structure([
            'annotations' => new external_multiple_structure(new external_single_structure([
                'id' => new external_value(PARAM_INT, 'The Annotation\'s id'),
                'kind' => new external_value(PARAM_ALPHA, 'highlight or area'),
                'page' => new external_value(PARAM_INT, 'The page number, from 1'),
                'rects' => new external_multiple_structure(self::rect_structure(), 'The mark\'s rectangles'),
                'quote' => new external_value(PARAM_RAW, 'The highlighted text', VALUE_OPTIONAL),
                'author' => new external_value(PARAM_TEXT, 'The author\'s full name'),
                'isown' => new external_value(PARAM_BOOL, 'Whether the current user wrote it'),
                'isteacher' => new external_value(PARAM_BOOL, 'Whether its author carries the Teacher badge'),
                'isedited' => new external_value(PARAM_BOOL, 'Whether its comment has been edited'),
                'isdeleted' => new external_value(PARAM_BOOL, 'Whether it is a placeholder kept for its Replies'),
                'comment' => new external_value(PARAM_RAW, 'The comment, as plain text'),
                'commenthtml' => new external_value(PARAM_RAW, 'The comment, as HTML'),
                'reactions' => self::chips_structure(),
                'replies' => new external_multiple_structure(new external_single_structure([
                    'id' => new external_value(PARAM_INT, 'The Reply\'s id'),
                    'parentid' => new external_value(
                        PARAM_INT,
                        'The Reply it responds to; null for the Annotation',
                        VALUE_OPTIONAL
                    ),
                    'depth' => new external_value(PARAM_INT, 'Nesting depth: 1 for a Reply to the Annotation'),
                    'author' => new external_value(PARAM_TEXT, 'The author\'s full name'),
                    'isown' => new external_value(PARAM_BOOL, 'Whether the current user wrote it'),
                    'isteacher' => new external_value(PARAM_BOOL, 'Whether its author carries the Teacher badge'),
                    'isedited' => new external_value(PARAM_BOOL, 'Whether its comment has been edited'),
                    'isdeleted' => new external_value(PARAM_BOOL, 'Whether it is a placeholder kept for its Replies'),
                    'comment' => new external_value(PARAM_RAW, 'The comment, as plain text'),
                    'commenthtml' => new external_value(PARAM_RAW, 'The comment, as HTML'),
                    'reactions' => self::chips_structure(),
                ]), 'The thread, each Reply followed by the Replies to it'),
            ])),
        ]);
    }
}
