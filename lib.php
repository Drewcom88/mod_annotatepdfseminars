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
 * Callbacks for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Report which Moodle features this module supports.
 *
 * @param string $feature A FEATURE_xx constant.
 * @return mixed True or false for most features, or a value for FEATURE_MOD_PURPOSE; null if unknown.
 */
function annotatepdfseminars_supports($feature) {
    switch ($feature) {
        case FEATURE_MOD_INTRO:
        case FEATURE_SHOW_DESCRIPTION:
        case FEATURE_BACKUP_MOODLE2:
        case FEATURE_COMPLETION_TRACKS_VIEWS:
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
        case FEATURE_GRADE_OUTCOMES:
        case FEATURE_GROUPS:
        case FEATURE_GROUPINGS:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_COLLABORATION;
        default:
            return null;
    }
}

/**
 * Information about an Activity cached with the course, including its completion rules.
 *
 * @param stdClass $coursemodule The course module.
 * @return cached_cm_info|false The information, or false if the Activity is missing.
 */
function annotatepdfseminars_get_coursemodule_info($coursemodule) {
    global $DB;

    $activity = $DB->get_record(
        'annotatepdfseminars',
        ['id' => $coursemodule->instance],
        'id, name, intro, introformat, completionreplies'
    );
    if (!$activity) {
        return false;
    }
    $info = new cached_cm_info();
    $info->name = $activity->name;
    if ($coursemodule->showdescription) {
        $info->content = format_module_intro('annotatepdfseminars', $activity, $coursemodule->id, false);
    }
    if ($coursemodule->completion == COMPLETION_TRACKING_AUTOMATIC) {
        $info->customdata['customcompletionrules']['completionreplies'] = (int) $activity->completionreplies;
    }
    return $info;
}

/**
 * Create an Activity.
 *
 * @param stdClass $data The submitted settings form data.
 * @param mod_annotatepdfseminars_mod_form|null $mform The settings form.
 * @return int The new Activity's id.
 */
function annotatepdfseminars_add_instance(stdClass $data, $mform = null): int {
    global $DB;

    $data->timecreated = time();
    $data->timemodified = $data->timecreated;
    $data->timeclose = empty($data->timeclose) ? 0 : (int) $data->timeclose;
    return $DB->insert_record('annotatepdfseminars', $data);
}

/**
 * Update an Activity's settings.
 *
 * @param stdClass $data The submitted settings form data.
 * @param mod_annotatepdfseminars_mod_form|null $mform The settings form.
 * @return bool True on success.
 */
function annotatepdfseminars_update_instance(stdClass $data, $mform = null): bool {
    global $DB;

    $data->id = $data->instance;
    $data->timemodified = time();
    $data->timeclose = empty($data->timeclose) ? 0 : (int) $data->timeclose;
    return $DB->update_record('annotatepdfseminars', $data);
}

/**
 * Delete an Activity and everything in it.
 *
 * @param int $id The Activity's id.
 * @return bool True on success, false if the Activity does not exist.
 */
function annotatepdfseminars_delete_instance(int $id): bool {
    global $DB;

    if (!$DB->record_exists('annotatepdfseminars', ['id' => $id])) {
        return false;
    }
    // Files go with the course module's context, which Moodle deletes itself.
    $annotationsql = fn(string $param) => "SELECT a.id FROM {annotatepdfseminars_annot} a
                                             JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
                                            WHERE d.activityid = :{$param}";
    $DB->delete_records_select(
        'annotatepdfseminars_react',
        "(posttype = 'annotation' AND postid IN ({$annotationsql('activityid1')}))
            OR (posttype = 'reply' AND postid IN (SELECT r.id FROM {annotatepdfseminars_reply} r
                                                   WHERE r.annotationid IN ({$annotationsql('activityid2')})))",
        ['activityid1' => $id, 'activityid2' => $id]
    );
    $DB->delete_records_select(
        'annotatepdfseminars_reply',
        'annotationid IN (SELECT a.id FROM {annotatepdfseminars_annot} a
                            JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
                           WHERE d.activityid = :activityid)',
        ['activityid' => $id]
    );
    $DB->delete_records_select(
        'annotatepdfseminars_annot',
        'documentid IN (SELECT id FROM {annotatepdfseminars_document} WHERE activityid = :activityid)',
        ['activityid' => $id]
    );
    $DB->delete_records('annotatepdfseminars_document', ['activityid' => $id]);
    $DB->delete_records('annotatepdfseminars', ['id' => $id]);
    return true;
}

/**
 * Serve a Document's PDF to people who can view the Activity.
 *
 * @param stdClass $course The course.
 * @param stdClass $cm The Activity's course module.
 * @param context $context The Activity's context.
 * @param string $filearea The file area.
 * @param array $args The remaining path: Document id, then file name.
 * @param bool $forcedownload Whether to force a download.
 * @param array $options Options for sending the file.
 * @return bool False if the file was not found; otherwise the file is sent.
 */
function annotatepdfseminars_pluginfile(
    $course,
    $cm,
    $context,
    $filearea,
    array $args,
    $forcedownload,
    array $options = []
) {
    if ($context->contextlevel != CONTEXT_MODULE || $filearea !== \mod_annotatepdfseminars\documents::FILEAREA) {
        return false;
    }
    require_login($course, true, $cm);
    require_capability('mod/annotatepdfseminars:view', $context);

    $documentid = (int) array_shift($args);
    $filename = array_pop($args);
    try {
        // Hidden Documents are served only to people who can manage Documents.
        (new \mod_annotatepdfseminars\documents(cm_info::create($cm)))->get($documentid);
    } catch (dml_missing_record_exception $e) {
        return false;
    }
    $file = get_file_storage()->get_file($context->id, 'mod_annotatepdfseminars', $filearea, $documentid, '/', $filename);
    if (!$file || $file->is_directory()) {
        return false;
    }
    send_stored_file($file, null, 0, $forcedownload, $options);
}
