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
 * Rename a Document, and replace its PDF while no one has annotated it.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$documentid = required_param('documentid', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'annotatepdfseminars');
require_login($course, false, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/annotatepdfseminars:managedocuments', $context);

$documents = new \mod_annotatepdfseminars\documents($cm);
$document = $documents->get($documentid);
$canreplace = $documents->can_replace_pdf($documentid);
$activityurl = new moodle_url('/mod/annotatepdfseminars/view.php', ['id' => $cm->id]);

$PAGE->set_url('/mod/annotatepdfseminars/editdocument.php', ['id' => $cm->id, 'documentid' => $documentid]);
$PAGE->set_title(get_string('editdocument', 'annotatepdfseminars'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->activityheader->disable();
$PAGE->navbar->add(get_string('editdocument', 'annotatepdfseminars'));

$form = new \mod_annotatepdfseminars\form\add_document(
    null,
    ['cmid' => $cm->id, 'documentid' => $documentid, 'canreplace' => $canreplace]
);
if ($form->is_cancelled()) {
    redirect($activityurl);
}
if ($data = $form->get_data()) {
    $draftitemid = null;
    if ($canreplace && !empty($data->pdf)) {
        $usercontext = context_user::instance($USER->id);
        $hasfile = (bool) get_file_storage()->get_area_files($usercontext->id, 'user', 'draft', $data->pdf, 'id', false);
        $draftitemid = $hasfile ? (int) $data->pdf : null;
    }
    try {
        $documents->update($documentid, $data->title, $draftitemid);
        redirect(
            $activityurl,
            get_string('documentsaved', 'annotatepdfseminars'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (moodle_exception $e) {
        if (!in_array($e->errorcode, ['notapdf', 'pdflocked'], true)) {
            throw $e;
        }
        \core\notification::error($e->getMessage());
    }
}
$form->set_data(['title' => $document->title]);

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('editdocument', 'annotatepdfseminars'));
$form->display();
echo $OUTPUT->footer();
