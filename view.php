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
 * Show a Seminar reading Activity.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/completionlib.php');

$id = required_param('id', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($id, 'annotatepdfseminars');
$activity = $DB->get_record('annotatepdfseminars', ['id' => $cm->instance], '*', MUST_EXIST);

require_login($course, true, $cm);
$context = context_module::instance($cm->id);
require_capability('mod/annotatepdfseminars:view', $context);

$event = \mod_annotatepdfseminars\event\course_module_viewed::create([
    'objectid' => $activity->id,
    'context' => $context,
]);
$event->add_record_snapshot('course', $course);
$event->add_record_snapshot('course_modules', $cm);
$event->add_record_snapshot('annotatepdfseminars', $activity);
$event->trigger();

$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$PAGE->set_url('/mod/annotatepdfseminars/view.php', ['id' => $cm->id]);
$PAGE->set_title(format_string($activity->name));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->set_activity_record($activity);

echo $OUTPUT->header();

if (!empty($activity->timeclose)) {
    $key = $activity->timeclose > time() ? 'closeson' : 'closed';
    echo $OUTPUT->notification(
        get_string($key, 'annotatepdfseminars', userdate($activity->timeclose)),
        \core\output\notification::NOTIFY_INFO,
        false
    );
}

$documents = new \mod_annotatepdfseminars\documents($cm);
$canmanage = has_capability('mod/annotatepdfseminars:managedocuments', $context);
$documenturl = '/mod/annotatepdfseminars/document.php';
$all = $documents->list();
$listed = [];
foreach ($all as $position => $document) {
    $entry = [
        'id' => $document->id,
        'title' => format_string($document->title, true, ['context' => $context]),
        'url' => (new moodle_url($documenturl, ['id' => $cm->id, 'documentid' => $document->id]))->out(false),
        'hidden' => (bool) $document->hidden,
        'canmanage' => $canmanage,
    ];
    if ($canmanage) {
        $entry += [
            'editurl' => (new moodle_url(
                '/mod/annotatepdfseminars/editdocument.php',
                ['id' => $cm->id, 'documentid' => $document->id]
            ))->out(false),
            'manageurl' => (new moodle_url('/mod/annotatepdfseminars/managedocument.php'))->out(false),
            'cmid' => $cm->id,
            'sesskey' => sesskey(),
            'canmoveup' => $position > 0,
            'canmovedown' => $position < count($all) - 1,
            'candelete' => $documents->can_delete($document->id),
        ];
    }
    $listed[] = $entry;
}
$addbutton = '';
if ($canmanage) {
    $addbutton = $OUTPUT->render(new single_button(
        new moodle_url('/mod/annotatepdfseminars/adddocument.php', ['id' => $cm->id]),
        get_string('adddocument', 'annotatepdfseminars'),
        'get',
        single_button::BUTTON_PRIMARY
    ));
}
echo $OUTPUT->render_from_template('mod_annotatepdfseminars/documents', [
    'documents' => $listed,
    'hasdocuments' => !empty($listed),
    'addbutton' => $addbutton,
]);

echo $OUTPUT->footer();
