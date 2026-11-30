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

namespace mod_annotatepdfseminars\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider for mod_annotatepdfseminars: people's Annotations.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Joins an Annotation to its Activity's course module context. */
    private const FROM = "FROM {annotatepdfseminars_annot} a
                          JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
                          JOIN {course_modules} cm ON cm.instance = d.activityid
                          JOIN {modules} m ON m.id = cm.module AND m.name = 'annotatepdfseminars'
                          JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextlevel";

    /**
     * Describe the personal data stored.
     *
     * @param collection $collection The collection to add to.
     * @return collection The collection.
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('annotatepdfseminars_annot', [
            'userid' => 'privacy:metadata:annot:userid',
            'page' => 'privacy:metadata:annot:page',
            'quote' => 'privacy:metadata:annot:quote',
            'comment' => 'privacy:metadata:annot:comment',
            'timecreated' => 'privacy:metadata:annot:timecreated',
            'timemodified' => 'privacy:metadata:annot:timemodified',
        ], 'privacy:metadata:annot');
        return $collection;
    }

    /**
     * Find the Activities in which a person has annotated.
     *
     * @param int $userid The person.
     * @return contextlist The Activities' contexts.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $contextlist->add_from_sql(
            "SELECT DISTINCT ctx.id " . self::FROM . " WHERE a.userid = :userid",
            ['contextlevel' => CONTEXT_MODULE, 'userid' => $userid]
        );
        return $contextlist;
    }

    /**
     * Find the people who have annotated in an Activity.
     *
     * @param userlist $userlist The list to add them to.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $userlist->add_from_sql(
            'userid',
            "SELECT a.userid " . self::FROM . " WHERE ctx.id = :contextid",
            ['contextlevel' => CONTEXT_MODULE, 'contextid' => $context->id]
        );
    }

    /**
     * Export a person's Annotations in the given Activities.
     *
     * @param approved_contextlist $contextlist The person and the Activities' contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;

        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof \context_module) {
                continue;
            }
            $records = $DB->get_records_sql(
                "SELECT a.*, d.title " . self::FROM . " WHERE ctx.id = :contextid AND a.userid = :userid ORDER BY a.id",
                ['contextlevel' => CONTEXT_MODULE, 'contextid' => $context->id, 'userid' => $userid]
            );
            if (!$records) {
                continue;
            }
            $annotations = array_values(array_map(fn(\stdClass $record) => (object) [
                'document' => format_string($record->title, true, ['context' => $context]),
                'page' => (int) $record->page,
                'quote' => $record->quote,
                'comment' => $record->comment,
                'timecreated' => transform::datetime($record->timecreated),
                'timemodified' => transform::datetime($record->timemodified),
            ], $records));
            writer::with_context($context)->export_data(
                [get_string('privacy:annotations', 'annotatepdfseminars')],
                (object) ['annotations' => $annotations]
            );
        }
    }

    /**
     * Delete everyone's Annotations in an Activity.
     *
     * @param \context $context The Activity's context.
     */
    public static function delete_data_for_all_users_in_context(\context $context) {
        if ($context instanceof \context_module) {
            self::delete_where($context, null);
        }
    }

    /**
     * Delete a person's Annotations in the given Activities.
     *
     * @param approved_contextlist $contextlist The person and the Activities' contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_module) {
                self::delete_where($context, [$contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Delete the given people's Annotations in an Activity.
     *
     * @param approved_userlist $userlist The people and the Activity's context.
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        $context = $userlist->get_context();
        if ($context instanceof \context_module && $userlist->get_userids()) {
            self::delete_where($context, $userlist->get_userids());
        }
    }

    /**
     * Delete Annotations in an Activity, by everyone or by the given people.
     *
     * @param \context_module $context The Activity's context.
     * @param int[]|null $userids The people, or null for everyone.
     */
    private static function delete_where(\context_module $context, ?array $userids): void {
        global $DB;

        $params = ['contextlevel' => CONTEXT_MODULE, 'contextid' => $context->id];
        $where = 'ctx.id = :contextid';
        if ($userids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $where .= " AND a.userid $insql";
            $params += $inparams;
        }
        $ids = $DB->get_fieldset_sql("SELECT a.id " . self::FROM . " WHERE $where", $params);
        if ($ids) {
            $DB->delete_records_list('annotatepdfseminars_annot', 'id', $ids);
        }
    }
}
