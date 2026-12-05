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

/**
 * Web service definitions for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = [
    'mod_annotatepdfseminars_add_annotation' => [
        'classname' => \mod_annotatepdfseminars\external\add_annotation::class,
        'description' => 'Add an Annotation, a Highlight or an Area, to a Document.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/annotatepdfseminars:annotate',
    ],
    'mod_annotatepdfseminars_add_reply' => [
        'classname' => \mod_annotatepdfseminars\external\add_reply::class,
        'description' => 'Reply to an Annotation, or to a Reply in its thread.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/annotatepdfseminars:annotate',
    ],
    'mod_annotatepdfseminars_delete_annotation' => [
        'classname' => \mod_annotatepdfseminars\external\delete_annotation::class,
        'description' => 'Delete an Annotation: your own, or anyone\'s with permission.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_annotatepdfseminars_delete_reply' => [
        'classname' => \mod_annotatepdfseminars\external\delete_reply::class,
        'description' => 'Delete a Reply: your own, or anyone\'s with permission.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_annotatepdfseminars_edit_annotation' => [
        'classname' => \mod_annotatepdfseminars\external\edit_annotation::class,
        'description' => 'Change the comment on one of your Annotations.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_annotatepdfseminars_edit_reply' => [
        'classname' => \mod_annotatepdfseminars\external\edit_reply::class,
        'description' => 'Change the comment on one of your Replies.',
        'type' => 'write',
        'ajax' => true,
    ],
    'mod_annotatepdfseminars_get_annotations' => [
        'classname' => \mod_annotatepdfseminars\external\get_annotations::class,
        'description' => 'Get the Annotations on a Document.',
        'type' => 'read',
        'ajax' => true,
        'capabilities' => 'mod/annotatepdfseminars:view',
    ],
    'mod_annotatepdfseminars_toggle_reaction' => [
        'classname' => \mod_annotatepdfseminars\external\toggle_reaction::class,
        'description' => 'Add or remove your Reaction on an Annotation or Reply.',
        'type' => 'write',
        'ajax' => true,
        'capabilities' => 'mod/annotatepdfseminars:annotate',
    ],
];
