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
 * Move a Document up or down the list, hide or show it, or delete it after confirmation.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$documentid = required_param('documentid', PARAM_INT);
$action = required_param('action', PARAM_ALPHA);
$confirm = optional_param('confirm', 0, PARAM_BOOL);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'annotatepdfseminars');
require_login($course, false, $cm);
require_sesskey();
$PAGE->set_url('/mod/annotatepdfseminars/managedocument.php', ['id' => $cm->id]);

$documents = new \mod_annotatepdfseminars\documents($cm);
$activityurl = new moodle_url('/mod/annotatepdfseminars/view.php', ['id' => $cm->id]);

if ($action === 'delete') {
    $document = $documents->get($documentid);
    $title = format_string($document->title, true, ['context' => $cm->context]);
    if (!$confirm) {
        require_capability('mod/annotatepdfseminars:managedocuments', $cm->context);
        $PAGE->set_title(get_string('deletedocument', 'annotatepdfseminars'));
        $PAGE->set_heading(format_string($course->fullname));
        $PAGE->activityheader->disable();
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('deletedocumentconfirm', 'annotatepdfseminars', $title),
            new moodle_url(
                '/mod/annotatepdfseminars/managedocument.php',
                ['id' => $cm->id, 'documentid' => $documentid, 'action' => 'delete', 'confirm' => 1, 'sesskey' => sesskey()]
            ),
            $activityurl
        );
        echo $OUTPUT->footer();
        die();
    }
    $documents->delete($documentid);
    redirect(
        $activityurl,
        get_string('documentdeleted', 'annotatepdfseminars', $title),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

match ($action) {
    'moveup' => $documents->move($documentid, -1),
    'movedown' => $documents->move($documentid, 1),
    'hide' => $documents->set_hidden($documentid, true),
    'show' => $documents->set_hidden($documentid, false),
    default => throw new moodle_exception('invalidaction', 'error'),
};
redirect($activityurl);
