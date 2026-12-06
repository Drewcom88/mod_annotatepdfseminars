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

namespace mod_annotatepdfseminars;

/**
 * Reactions on an Activity's Annotations and Replies: toggling them and summarising them as Chips.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reactions {
    /** @var string The table holding Reactions. */
    public const TABLE = 'annotatepdfseminars_react';

    /** @var string Reactions on an Annotation. */
    public const ANNOTATION = 'annotation';

    /** @var string Reactions on a Reply. */
    public const REPLY = 'reply';

    /**
     * Work with the Reactions in one Activity.
     *
     * @param \cm_info $cm The Activity's course module.
     */
    public function __construct(
        /** @var \cm_info The Activity's course module. */
        private readonly \cm_info $cm,
    ) {
    }

    /**
     * Add the current user's Reaction of a type to a post, or remove it if they already hold it.
     *
     * @param string $posttype ANNOTATION or REPLY.
     * @param int $postid The post's id.
     * @param string $reaction The Reaction type's key.
     * @return bool True if the Reaction was added, false if it was removed.
     */
    public function toggle(string $posttype, int $postid, string $reaction): bool {
        global $DB, $USER;

        require_capability('mod/annotatepdfseminars:annotate', $this->cm->context);
        closing::require_open($this->cm);
        if (reaction_type::tryFrom($reaction) === null) {
            throw new \invalid_parameter_exception('Unknown Reaction type.');
        }
        $documentid = $this->require_live_post($posttype, $postid);

        $conditions = ['posttype' => $posttype, 'postid' => $postid, 'userid' => $USER->id, 'reaction' => $reaction];
        $other = ['posttype' => $posttype, 'postid' => $postid, 'documentid' => $documentid, 'reaction' => $reaction];
        if ($id = $DB->get_field(self::TABLE, 'id', $conditions)) {
            $DB->delete_records(self::TABLE, ['id' => $id]);
            event\reaction_removed::create(['objectid' => $id, 'context' => $this->cm->context, 'other' => $other])->trigger();
            return false;
        }
        try {
            $id = $DB->insert_record(self::TABLE, (object) ($conditions + ['timecreated' => time()]));
        } catch (\dml_write_exception $e) {
            // A simultaneous request added the same Reaction first; the outcome is the same.
            return true;
        }
        event\reaction_added::create(['objectid' => $id, 'context' => $this->cm->context, 'other' => $other])->trigger();
        return true;
    }

    /**
     * Check a post belongs to this Activity and is not a deleted placeholder.
     *
     * @param string $posttype ANNOTATION or REPLY.
     * @param int $postid The post's id.
     * @return int The Document the post is on.
     * @throws \dml_missing_record_exception If it does not, or is.
     */
    private function require_live_post(string $posttype, int $postid): int {
        global $DB;

        $sql = match ($posttype) {
            self::ANNOTATION => "SELECT a.documentid
                                   FROM {" . annotations::TABLE . "} a
                                   JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
                                  WHERE a.id = :id AND a.deleted = 0 AND d.activityid = :activityid",
            self::REPLY => "SELECT a.documentid
                              FROM {" . replies::TABLE . "} r
                              JOIN {" . annotations::TABLE . "} a ON a.id = r.annotationid
                              JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
                             WHERE r.id = :id AND r.deleted = 0 AND d.activityid = :activityid",
            default => throw new \invalid_parameter_exception('Unknown kind of post.'),
        };
        return (int) $DB->get_field_sql($sql, ['id' => $postid, 'activityid' => $this->cm->instance], MUST_EXIST);
    }

    /**
     * The Chips of each of some posts, as the current user sees them.
     *
     * @param string $posttype ANNOTATION or REPLY.
     * @param int[] $postids The posts' ids.
     * @return array Post id => list of Chips in the fixed order, each with type, count, reacted and description
     *     (who reacted, naming people only for viewers allowed to see them).
     */
    public function chips(string $posttype, array $postids): array {
        global $DB, $USER;

        $postids = array_values(array_unique(array_map('intval', $postids)));
        $chips = array_fill_keys($postids, []);
        if (!$postids) {
            return $chips;
        }
        [$insql, $params] = $DB->get_in_or_equal($postids, SQL_PARAMS_NAMED);
        $rows = $DB->get_records_select(
            self::TABLE,
            "posttype = :posttype AND postid $insql",
            $params + ['posttype' => $posttype],
            'timecreated, id',
            'id, postid, reaction, userid'
        );

        // Post id => Reaction type => Reactors, earliest first.
        $reactors = [];
        foreach ($rows as $row) {
            if (reaction_type::tryFrom($row->reaction) !== null) {
                $reactors[(int) $row->postid][$row->reaction][] = (int) $row->userid;
            }
        }

        $canviewreactors = has_capability('mod/annotatepdfseminars:viewreactors', $this->cm->context);
        $names = $canviewreactors ? $this->names_to_show($reactors, (int) $USER->id) : [];
        foreach ($reactors as $postid => $bytype) {
            foreach (reaction_type::cases() as $type) {
                if (empty($bytype[$type->value])) {
                    continue;
                }
                $ids = $bytype[$type->value];
                $chips[$postid][] = [
                    'type' => $type->value,
                    'count' => count($ids),
                    'reacted' => in_array((int) $USER->id, $ids, true),
                    'description' => reactor_description::describe($type, $ids, (int) $USER->id, $canviewreactors, $names),
                ];
            }
        }
        return $chips;
    }

    /**
     * The display names of everyone who will be named in a description.
     *
     * @param array $reactors Post id => Reaction type => Reactors.
     * @param int $viewerid The viewer.
     * @return array Display names, by user id.
     */
    private function names_to_show(array $reactors, int $viewerid): array {
        global $DB;

        $ids = [];
        foreach ($reactors as $bytype) {
            foreach ($bytype as $typereactors) {
                $ids = array_merge($ids, reactor_description::shown_ids($typereactors, $viewerid));
            }
        }
        $ids = array_values(array_unique(array_diff($ids, [$viewerid])));
        if (!$ids) {
            return [];
        }
        $fields = 'id, ' . implode(', ', \core_user\fields::get_name_fields());
        $users = $DB->get_records_list('user', 'id', $ids, '', $fields);
        return array_map(
            fn(\stdClass $user) => fullname($user, has_capability('moodle/site:viewfullnames', $this->cm->context)),
            $users
        );
    }
}
