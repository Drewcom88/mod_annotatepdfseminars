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
 * Privacy provider for mod_annotatepdfseminars: people's Annotations and Replies.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string Joins a Reply to its Annotation, and so to its Activity's course module context. */
    private const FROM_REPLIES = "FROM {annotatepdfseminars_reply} r
                                  JOIN {annotatepdfseminars_annot} a ON a.id = r.annotationid
                                  JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
                                  JOIN {course_modules} cm ON cm.instance = d.activityid
                                  JOIN {modules} m ON m.id = cm.module AND m.name = 'annotatepdfseminars'
                                  JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextlevel";

    /** @var string[] Join Reactions on Annotations, and on Replies, to their Activity's course module context. */
    private const FROM_REACTIONS = [
        "FROM {annotatepdfseminars_react} x
         JOIN {annotatepdfseminars_annot} a ON x.posttype = 'annotation' AND a.id = x.postid
         JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
         JOIN {course_modules} cm ON cm.instance = d.activityid
         JOIN {modules} m ON m.id = cm.module AND m.name = 'annotatepdfseminars'
         JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextlevel",
        "FROM {annotatepdfseminars_react} x
         JOIN {annotatepdfseminars_reply} r ON x.posttype = 'reply' AND r.id = x.postid
         JOIN {annotatepdfseminars_annot} a ON a.id = r.annotationid
         JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
         JOIN {course_modules} cm ON cm.instance = d.activityid
         JOIN {modules} m ON m.id = cm.module AND m.name = 'annotatepdfseminars'
         JOIN {context} ctx ON ctx.instanceid = cm.id AND ctx.contextlevel = :contextlevel",
    ];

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
        $collection->add_database_table('annotatepdfseminars_reply', [
            'userid' => 'privacy:metadata:reply:userid',
            'comment' => 'privacy:metadata:reply:comment',
            'timecreated' => 'privacy:metadata:reply:timecreated',
            'timemodified' => 'privacy:metadata:reply:timemodified',
        ], 'privacy:metadata:reply');
        $collection->add_database_table('annotatepdfseminars_react', [
            'userid' => 'privacy:metadata:react:userid',
            'reaction' => 'privacy:metadata:react:reaction',
            'timecreated' => 'privacy:metadata:react:timecreated',
        ], 'privacy:metadata:react');
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Find the Activities in which a person has annotated or replied.
     *
     * @param int $userid The person.
     * @return contextlist The Activities' contexts.
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        $contextlist = new contextlist();
        $params = ['contextlevel' => CONTEXT_MODULE, 'userid' => $userid];
        $contextlist->add_from_sql("SELECT DISTINCT ctx.id " . self::FROM . " WHERE a.userid = :userid", $params);
        $contextlist->add_from_sql("SELECT DISTINCT ctx.id " . self::FROM_REPLIES . " WHERE r.userid = :userid", $params);
        foreach (self::FROM_REACTIONS as $from) {
            $contextlist->add_from_sql("SELECT DISTINCT ctx.id $from WHERE x.userid = :userid", $params);
        }
        return $contextlist;
    }

    /**
     * Find the people who have annotated or replied in an Activity.
     *
     * @param userlist $userlist The list to add them to.
     */
    public static function get_users_in_context(userlist $userlist) {
        $context = $userlist->get_context();
        if (!$context instanceof \context_module) {
            return;
        }
        $params = ['contextlevel' => CONTEXT_MODULE, 'contextid' => $context->id];
        $userlist->add_from_sql('userid', "SELECT a.userid " . self::FROM . " WHERE ctx.id = :contextid", $params);
        $userlist->add_from_sql('userid', "SELECT r.userid " . self::FROM_REPLIES . " WHERE ctx.id = :contextid", $params);
        foreach (self::FROM_REACTIONS as $from) {
            $userlist->add_from_sql('userid', "SELECT x.userid $from WHERE ctx.id = :contextid", $params);
        }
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
            self::export_replies($context, $userid);
            self::export_reactions($context, $userid);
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
        $annotationwhere = 'ctx.id = :contextid';
        $replywhere = 'ctx.id = :contextid';
        if ($userids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
            $annotationwhere .= " AND a.userid $insql";
            $replywhere .= " AND r.userid $insql";
            $params += $inparams;
        }
        $reactionwhere = str_replace('a.userid', 'x.userid', $annotationwhere);
        $reactionids = [];
        foreach (self::FROM_REACTIONS as $from) {
            $reactionids = array_merge($reactionids, $DB->get_fieldset_sql("SELECT x.id $from WHERE $reactionwhere", $params));
        }
        if ($reactionids) {
            $DB->delete_records_list('annotatepdfseminars_react', 'id', $reactionids);
        }

        $annotationids = $DB->get_fieldset_sql("SELECT a.id " . self::FROM . " WHERE $annotationwhere", $params);
        $replyids = $DB->get_fieldset_sql("SELECT r.id " . self::FROM_REPLIES . " WHERE $replywhere ORDER BY r.id DESC", $params);

        if ($userids === null) {
            // Everyone's: the whole discussion goes.
            if ($replyids) {
                $DB->delete_records_list('annotatepdfseminars_reply', 'id', $replyids);
            }
            if ($annotationids) {
                $DB->delete_records_list('annotatepdfseminars_annot', 'id', $annotationids);
            }
            return;
        }

        // Particular people's: their posts go, leaving placeholders where others' Replies hang beneath them.
        // Newest Replies first, so a Reply's own Replies are dealt with before it.
        foreach ($replyids as $replyid) {
            \mod_annotatepdfseminars\replies::delete_or_keep_as_placeholder((int) $replyid);
        }
        foreach ($annotationids as $annotationid) {
            if ($DB->record_exists('annotatepdfseminars_annot', ['id' => $annotationid])) {
                \mod_annotatepdfseminars\annotations::delete_or_keep_as_placeholder((int) $annotationid);
            }
        }
    }

    /**
     * Export a person's Replies in an Activity.
     *
     * @param \context_module $context The Activity's context.
     * @param int $userid The person.
     */
    private static function export_replies(\context_module $context, int $userid): void {
        global $DB;

        $records = $DB->get_records_sql(
            "SELECT r.*, d.title " . self::FROM_REPLIES . " WHERE ctx.id = :contextid AND r.userid = :userid ORDER BY r.id",
            ['contextlevel' => CONTEXT_MODULE, 'contextid' => $context->id, 'userid' => $userid]
        );
        if (!$records) {
            return;
        }
        $replies = array_values(array_map(fn(\stdClass $record) => (object) [
            'document' => format_string($record->title, true, ['context' => $context]),
            'comment' => $record->comment,
            'timecreated' => transform::datetime($record->timecreated),
            'timemodified' => transform::datetime($record->timemodified),
        ], $records));
        writer::with_context($context)->export_data(
            [get_string('privacy:replies', 'annotatepdfseminars')],
            (object) ['replies' => $replies]
        );
    }

    /**
     * Export a person's Reactions in an Activity.
     *
     * @param \context_module $context The Activity's context.
     * @param int $userid The person.
     */
    private static function export_reactions(\context_module $context, int $userid): void {
        global $DB;

        $records = [];
        foreach (self::FROM_REACTIONS as $from) {
            $records = array_merge($records, array_values($DB->get_records_sql(
                "SELECT x.*, d.title $from WHERE ctx.id = :contextid AND x.userid = :userid",
                ['contextlevel' => CONTEXT_MODULE, 'contextid' => $context->id, 'userid' => $userid]
            )));
        }
        if (!$records) {
            return;
        }
        usort($records, fn($a, $b) => $a->id <=> $b->id);
        $reactions = array_map(fn(\stdClass $record) => (object) [
            'document' => format_string($record->title, true, ['context' => $context]),
            'on' => $record->posttype,
            'reaction' => get_string('reaction:' . $record->reaction, 'annotatepdfseminars'),
            'timecreated' => transform::datetime($record->timecreated),
        ], $records);
        writer::with_context($context)->export_data(
            [get_string('privacy:reactions', 'annotatepdfseminars')],
            (object) ['reactions' => $reactions]
        );
    }
}
