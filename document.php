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
 * Read one Document of a Seminar reading Activity.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

$id = required_param('id', PARAM_INT);
$documentid = required_param('documentid', PARAM_INT);
$annotationid = optional_param('annotationid', 0, PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'annotatepdfseminars');
require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/annotatepdfseminars:view', $context);

$documents = new \mod_annotatepdfseminars\documents($cm);
$document = $documents->get($documentid);
$title = format_string($document->title, true, ['context' => $context]);
$pdfurl = $documents->pdf_url($document);

$PAGE->set_url('/mod/annotatepdfseminars/document.php', ['id' => $cm->id, 'documentid' => $document->id]);
$PAGE->set_title($title);
$PAGE->set_heading(format_string($course->fullname));
// Themes keep the Activity's name as the page's main heading; the Document's title goes beneath it, as core does
// for an activity's sub-pages.
$PAGE->activityheader->set_attrs([
    'title' => $title,
    'description' => '',
    'hidecompletion' => true,
]);
$PAGE->navbar->add($title);

echo $OUTPUT->header();
$closed = \mod_annotatepdfseminars\closing::is_closed($cm);
$timeclose = \mod_annotatepdfseminars\closing::time($cm);
if ($timeclose) {
    echo $OUTPUT->notification(
        get_string($closed ? 'closed' : 'closeson', 'annotatepdfseminars', userdate($timeclose)),
        \core\output\notification::NOTIFY_INFO,
        false
    );
}
if (!$pdfurl) {
    echo $OUTPUT->notification(get_string('documentmissing', 'annotatepdfseminars'), \core\output\notification::NOTIFY_ERROR);
} else {
    echo $OUTPUT->render_from_template('mod_annotatepdfseminars/viewer', [
        'backurl' => (new moodle_url('/mod/annotatepdfseminars/view.php', ['id' => $cm->id]))->out(false),
        'activityname' => format_string($cm->name, true, ['context' => $context]),
        'canannotate' => !$closed && has_capability('mod/annotatepdfseminars:annotate', $context),
        'candeleteany' => has_capability('mod/annotatepdfseminars:deleteany', $context),
    ]);
    // PDF.js's UMD build defines itself as a named RequireJS module; tell RequireJS where to find it.
    $pdfjs = (new moodle_url('/mod/annotatepdfseminars/thirdparty/pdfjs/pdf.min'))->out(false);
    $PAGE->requires->js_amd_inline('require.config({paths: {"pdfjs-dist/build/pdf": ' . json_encode($pdfjs) . '}});');
    $PAGE->requires->js_call_amd('mod_annotatepdfseminars/viewer', 'init', [
        (int) $cm->id,
        (int) $document->id,
        $pdfurl->out(false),
        (new moodle_url('/mod/annotatepdfseminars/thirdparty/pdfjs/pdf.worker.min.js'))->out(false),
        array_map(fn($type) => $type->value, \mod_annotatepdfseminars\reaction_type::cases()),
        $annotationid,
    ]);
}
echo $OUTPUT->footer();
