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
 * The Annotations on one Document: adding them and listing them.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class annotations {
    /** @var string The table holding Annotations. */
    public const TABLE = 'annotatepdfseminars_annot';

    /** @var string The kind of Annotation whose mark is a selected passage of text. */
    public const HIGHLIGHT = 'highlight';

    /** @var string The kind of Annotation whose mark is a box drawn on a page. */
    public const AREA = 'area';

    /** @var \stdClass The Document. */
    private readonly \stdClass $document;

    /**
     * Work with the Annotations on one of an Activity's Documents.
     *
     * @param \cm_info $cm The Activity's course module.
     * @param int $documentid The Document's id.
     * @throws \dml_missing_record_exception If the Activity has no such Document.
     */
    public function __construct(
        /** @var \cm_info The Activity's course module. */
        private readonly \cm_info $cm,
        int $documentid,
    ) {
        $this->document = (new documents($cm))->get($documentid);
    }

    /**
     * Work with the Annotations on the Document that holds a given Annotation.
     *
     * @param \cm_info $cm The Activity's course module.
     * @param int $annotationid The Annotation's id.
     * @return self
     * @throws \dml_missing_record_exception If the Activity has no such Annotation.
     */
    public static function containing(\cm_info $cm, int $annotationid): self {
        global $DB;

        $documentid = $DB->get_field_sql(
            "SELECT a.documentid
               FROM {" . self::TABLE . "} a
               JOIN {annotatepdfseminars_document} d ON d.id = a.documentid
              WHERE a.id = :id AND d.activityid = :activityid",
            ['id' => $annotationid, 'activityid' => $cm->instance],
            MUST_EXIST
        );
        return new self($cm, (int) $documentid);
    }

    /**
     * Add the current user's Highlight of a passage, with their comment.
     *
     * @param int $page The page number, from 1.
     * @param array $rects The passage's rectangles, each with x, y, width and height as fractions of the page.
     * @param string $quote The highlighted text.
     * @param string $comment The comment, as plain text.
     * @return int The new Annotation's id.
     */
    public function add_highlight(int $page, array $rects, string $quote, string $comment): int {
        $quote = trim($quote);
        if ($quote === '') {
            throw new \invalid_parameter_exception('A Highlight needs the text it marks.');
        }
        return $this->add(self::HIGHLIGHT, $page, $rects, $quote, $comment);
    }

    /**
     * Add the current user's Area: a box on a page, with their comment.
     *
     * @param int $page The page number, from 1.
     * @param array $box The box, with x, y, width and height as fractions of the page.
     * @param string $comment The comment, as plain text.
     * @return int The new Annotation's id.
     */
    public function add_area(int $page, array $box, string $comment): int {
        return $this->add(self::AREA, $page, [$box], null, $comment);
    }

    /**
     * Add one of the current user's Annotations.
     *
     * @param string $kind HIGHLIGHT or AREA.
     * @param int $page The page number, from 1.
     * @param array $rects The mark's rectangles, as fractions of the page.
     * @param string|null $quote The highlighted text, for a Highlight.
     * @param string $comment The comment, as plain text.
     * @return int The new Annotation's id.
     */
    private function add(string $kind, int $page, array $rects, ?string $quote, string $comment): int {
        global $DB, $USER;

        require_capability('mod/annotatepdfseminars:annotate', $this->cm->context);
        closing::require_open($this->cm);
        if ($page < 1) {
            throw new \invalid_parameter_exception('A mark must be on a page.');
        }
        $rects = self::clean_rects($rects);
        $comment = trim($comment);
        if ($comment === '') {
            throw new \moodle_exception('commentrequired', 'annotatepdfseminars');
        }

        $now = time();
        $id = $DB->insert_record(self::TABLE, (object) [
            'documentid' => $this->document->id,
            'userid' => $USER->id,
            'kind' => $kind,
            'page' => $page,
            'rects' => json_encode($rects),
            'quote' => $quote,
            'comment' => $comment,
            'timecreated' => $now,
            'timemodified' => $now,
        ]);
        event\annotation_created::create([
            'objectid' => $id,
            'context' => $this->cm->context,
            'other' => ['documentid' => $this->document->id],
        ])->trigger();
        return $id;
    }

    /**
     * Change the comment on one of the current user's Annotations.
     *
     * @param int $id The Annotation's id.
     * @param string $comment The new comment, as plain text.
     * @throws \dml_missing_record_exception If the Document has no such Annotation.
     */
    public function edit(int $id, string $comment): void {
        global $DB, $USER;

        require_capability('mod/annotatepdfseminars:annotate', $this->cm->context);
        $record = $DB->get_record(
            self::TABLE,
            ['id' => $id, 'documentid' => $this->document->id, 'deleted' => 0],
            '*',
            MUST_EXIST
        );
        if ($record->userid != $USER->id) {
            throw new \moodle_exception('notyours', 'annotatepdfseminars');
        }
        closing::require_open($this->cm);
        $comment = trim($comment);
        if ($comment === '') {
            throw new \moodle_exception('commentrequired', 'annotatepdfseminars');
        }
        $now = time();
        $DB->update_record(self::TABLE, (object) [
            'id' => $record->id,
            'comment' => $comment,
            'timeedited' => $now,
            'timemodified' => $now,
        ]);
        $this->log(event\annotation_updated::class, $id);
    }

    /**
     * Delete one of the Document's Annotations: the current user's own, or anyone's with permission.
     *
     * An Annotation with Replies is kept as a placeholder, without its author or content, so its thread survives.
     *
     * @param int $id The Annotation's id.
     * @throws \dml_missing_record_exception If the Document has no such Annotation.
     */
    public function delete(int $id): void {
        global $DB, $USER;

        $record = $DB->get_record(
            self::TABLE,
            ['id' => $id, 'documentid' => $this->document->id, 'deleted' => 0],
            '*',
            MUST_EXIST
        );
        if ($record->userid != $USER->id) {
            require_capability('mod/annotatepdfseminars:deleteany', $this->cm->context);
        } else {
            require_capability('mod/annotatepdfseminars:annotate', $this->cm->context);
        }
        closing::require_open_for_deleting($this->cm);
        self::delete_or_keep_as_placeholder($id);
        $this->log(event\annotation_deleted::class, $id);
    }

    /**
     * Log an event about one of the Document's Annotations.
     *
     * @param string $eventclass The event's class.
     * @param int $id The Annotation's id.
     */
    private function log(string $eventclass, int $id): void {
        $eventclass::create([
            'objectid' => $id,
            'context' => $this->cm->context,
            'other' => ['documentid' => (int) $this->document->id],
        ])->trigger();
    }

    /**
     * Remove an Annotation, or blank it into a placeholder if it has Replies.
     *
     * @param int $id The Annotation's id.
     */
    public static function delete_or_keep_as_placeholder(int $id): void {
        global $DB;

        $DB->delete_records(reactions::TABLE, ['posttype' => reactions::ANNOTATION, 'postid' => $id]);
        if ($DB->record_exists(replies::TABLE, ['annotationid' => $id])) {
            $DB->update_record(self::TABLE, (object) [
                'id' => $id,
                'userid' => 0,
                'quote' => null,
                'comment' => '',
                'deleted' => 1,
                'timeedited' => 0,
                'timemodified' => time(),
            ]);
        } else {
            $DB->delete_records(self::TABLE, ['id' => $id]);
        }
    }

    /**
     * List the Document's Annotations as the current user sees them.
     *
     * @return \stdClass[] In reading order, each with id, kind, page, rects, quote, author, isown, isteacher, isedited,
     *     isdeleted and commenthtml. A deleted Annotation kept for its Replies has no quote, author or comment.
     */
    public function list(): array {
        global $DB, $USER;

        $userfields = \core_user\fields::for_name()->get_sql('u');
        $records = $DB->get_records_sql(
            "SELECT a.*{$userfields->selects}
               FROM {" . self::TABLE . "} a
          LEFT JOIN {user} u ON u.id = a.userid
              WHERE a.documentid = :documentid
           ORDER BY a.id",
            ['documentid' => $this->document->id] + $userfields->params
        );

        $teachers = get_users_by_capability($this->cm->context, 'mod/annotatepdfseminars:showasteacher', 'u.id');

        $listed = array_values(array_map(fn(\stdClass $record) => (object) [
            'id' => (int) $record->id,
            'kind' => $record->kind,
            'page' => (int) $record->page,
            'rects' => json_decode($record->rects, true),
            'quote' => $record->deleted ? null : $record->quote,
            'author' => $record->deleted ? '' : fullname($record),
            'isown' => !$record->deleted && $record->userid == $USER->id,
            'isteacher' => !$record->deleted && isset($teachers[$record->userid]),
            'isedited' => !$record->deleted && $record->timeedited > 0,
            'isdeleted' => (bool) $record->deleted,
            'comment' => $record->deleted ? '' : $record->comment,
            'commenthtml' => $record->deleted ? '' : self::comment_html($record->comment, $this->cm->context),
        ], $records));

        // Reading order: by page, then from the top of the mark, then from its left.
        usort($listed, fn(\stdClass $a, \stdClass $b) => [$a->page, self::top($a), self::left($a), $a->id]
            <=> [$b->page, self::top($b), self::left($b), $b->id]);
        return $listed;
    }

    /**
     * Show a plain-text comment as HTML: escaped, with line breaks kept and links made clickable.
     *
     * @param string $comment The comment.
     * @param \context $context The Activity's context, for filters.
     * @return string HTML.
     */
    public static function comment_html(string $comment, \context $context): string {
        // Escape first, so FORMAT_MOODLE only adds line breaks and links and never runs the author's markup.
        return format_text(s($comment), FORMAT_MOODLE, ['context' => $context]);
    }

    /**
     * Check a mark's rectangles lie on the page, keeping only their position and size.
     *
     * @param array $rects Rectangles, each with x, y, width and height as fractions of the page.
     * @return array The rectangles, as a list.
     * @throws \invalid_parameter_exception If there are none, or one is incomplete or off the page.
     */
    private static function clean_rects(array $rects): array {
        if (!$rects) {
            throw new \invalid_parameter_exception('A mark needs at least one rectangle.');
        }
        $tolerance = 0.001;
        $clean = [];
        foreach ($rects as $rect) {
            $rect = (array) $rect;
            foreach (['x', 'y', 'width', 'height'] as $key) {
                if (!isset($rect[$key]) || !is_numeric($rect[$key])) {
                    throw new \invalid_parameter_exception("A mark's rectangle is missing its {$key}.");
                }
            }
            $rect = ['x' => (float) $rect['x'], 'y' => (float) $rect['y'],
                'width' => (float) $rect['width'], 'height' => (float) $rect['height']];
            if (
                $rect['x'] < 0 || $rect['y'] < 0 || $rect['width'] <= 0 || $rect['height'] <= 0
                    || $rect['x'] + $rect['width'] > 1 + $tolerance || $rect['y'] + $rect['height'] > 1 + $tolerance
            ) {
                throw new \invalid_parameter_exception("A mark's rectangle lies off the page.");
            }
            $clean[] = $rect;
        }
        return $clean;
    }

    /**
     * The top edge of an Annotation's mark.
     *
     * @param \stdClass $annotation A listed Annotation.
     * @return float As a fraction of the page.
     */
    private static function top(\stdClass $annotation): float {
        return min(array_column($annotation->rects, 'y'));
    }

    /**
     * The left edge of the topmost part of an Annotation's mark.
     *
     * @param \stdClass $annotation A listed Annotation.
     * @return float As a fraction of the page.
     */
    private static function left(\stdClass $annotation): float {
        $rects = $annotation->rects;
        usort($rects, fn($a, $b) => [$a['y'], $a['x']] <=> [$b['y'], $b['x']]);
        return $rects[0]['x'];
    }
}
