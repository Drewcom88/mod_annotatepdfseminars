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
 * Move a Document up or down the list, or hide or show it.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$documentid = required_param('documentid', PARAM_INT);
$action = required_param('action', PARAM_ALPHA);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'annotatepdfseminars');
require_login($course, false, $cm);
require_sesskey();
$PAGE->set_url('/mod/annotatepdfseminars/managedocument.php', ['id' => $cm->id]);

$documents = new \mod_annotatepdfseminars\documents($cm);
match ($action) {
    'moveup' => $documents->move($documentid, -1),
    'movedown' => $documents->move($documentid, 1),
    'hide' => $documents->set_hidden($documentid, true),
    'show' => $documents->set_hidden($documentid, false),
    default => throw new moodle_exception('invalidaction', 'error'),
};
redirect(new moodle_url('/mod/annotatepdfseminars/view.php', ['id' => $cm->id]));
