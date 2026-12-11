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
 * The Documents of one Activity: adding them and listing them.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class documents {
    /** @var string The file area holding each Document's PDF, keyed by Document id. */
    public const FILEAREA = 'document';

    /** @var string The table holding Documents. */
    private const TABLE = 'annotatepdfseminars_document';

    /**
     * Work with the Documents of one Activity.
     *
     * @param \cm_info $cm The Activity's course module.
     */
    public function __construct(
        /** @var \cm_info The Activity's course module. */
        private readonly \cm_info $cm,
    ) {
    }

    /**
     * Add a Document from a PDF the current user has uploaded.
     *
     * @param string $title The Document's title; if empty, the PDF's file name without its extension.
     * @param int $draftitemid The draft area holding the uploaded PDF.
     * @return \stdClass The new Document.
     */
    public function add(string $title, int $draftitemid): \stdClass {
        global $DB;

        require_capability('mod/annotatepdfseminars:managedocuments', $this->cm->context);
        $pdf = $this->uploaded_pdf($draftitemid);
        if (!$pdf) {
            throw new \moodle_exception('notapdf', 'annotatepdfseminars');
        }
        $title = trim($title);
        if ($title === '') {
            $title = pathinfo($pdf->get_filename(), PATHINFO_FILENAME);
        }

        $now = time();
        $document = (object) [
            'activityid' => $this->cm->instance,
            'title' => $title,
            'sortorder' => 1 + (int) $DB->get_field(
                self::TABLE,
                'COALESCE(MAX(sortorder), 0)',
                ['activityid' => $this->cm->instance]
            ),
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $document->id = $DB->insert_record(self::TABLE, $document);
        file_save_draft_area_files(
            $draftitemid,
            $this->cm->context->id,
            'mod_annotatepdfseminars',
            self::FILEAREA,
            $document->id,
            ['subdirs' => 0, 'maxfiles' => 1]
        );
        return $document;
    }

    /**
     * The single PDF in the current user's draft area, judged by its content rather than its name.
     *
     * @param int $draftitemid The draft area.
     * @return \stored_file|null The PDF, or null unless the area holds exactly one file and it is a PDF.
     */
    private function uploaded_pdf(int $draftitemid): ?\stored_file {
        global $USER;

        $files = get_file_storage()->get_area_files(
            \context_user::instance($USER->id)->id,
            'user',
            'draft',
            $draftitemid,
            'id',
            false
        );
        if (count($files) !== 1) {
            return null;
        }
        $file = reset($files);
        $handle = $file->get_content_file_handle();
        $signature = fread($handle, 5);
        fclose($handle);
        return $signature === '%PDF-' ? $file : null;
    }

    /**
     * Get one of the Activity's Documents.
     *
     * @param int $id The Document's id.
     * @return \stdClass The Document.
     * @throws \dml_missing_record_exception If the Activity has no such Document.
     */
    public function get(int $id): \stdClass {
        global $DB;

        $conditions = ['id' => $id, 'activityid' => $this->cm->instance];
        if (!$this->can_see_hidden()) {
            $conditions['hidden'] = 0;
        }
        return $DB->get_record(self::TABLE, $conditions, '*', MUST_EXIST);
    }

    /**
     * Hide a Document from people who cannot manage Documents, or show it again.
     *
     * @param int $id The Document's id.
     * @param bool $hidden Whether to hide it.
     */
    public function set_hidden(int $id, bool $hidden): void {
        global $DB;

        require_capability('mod/annotatepdfseminars:managedocuments', $this->cm->context);
        $this->get($id);
        $DB->update_record(self::TABLE, (object) ['id' => $id, 'hidden' => (int) $hidden, 'timemodified' => time()]);
    }

    /**
     * Whether the current user sees hidden Documents.
     *
     * @return bool
     */
    private function can_see_hidden(): bool {
        return has_capability('mod/annotatepdfseminars:managedocuments', $this->cm->context);
    }

    /**
     * The address of a Document's PDF.
     *
     * @param \stdClass $document The Document.
     * @return \moodle_url|null The address, or null if its PDF is missing.
     */
    public function pdf_url(\stdClass $document): ?\moodle_url {
        $files = get_file_storage()->get_area_files(
            $this->cm->context->id,
            'mod_annotatepdfseminars',
            self::FILEAREA,
            $document->id,
            'id',
            false
        );
        if (!$files) {
            return null;
        }
        $file = reset($files);
        return \moodle_url::make_pluginfile_url(
            $file->get_contextid(),
            $file->get_component(),
            $file->get_filearea(),
            $file->get_itemid(),
            $file->get_filepath(),
            $file->get_filename()
        );
    }

    /**
     * Rename a Document and, while no one has annotated it, replace its PDF.
     *
     * @param int $id The Document's id.
     * @param string $title The new title; if empty, the title stays as it is.
     * @param int|null $draftitemid A draft area holding a new PDF, or null to keep the PDF.
     */
    public function update(int $id, string $title, ?int $draftitemid): void {
        global $DB;

        require_capability('mod/annotatepdfseminars:managedocuments', $this->cm->context);
        $document = $this->get($id);
        if ($draftitemid !== null) {
            if (!$this->can_replace_pdf($id)) {
                throw new \moodle_exception('pdflocked', 'annotatepdfseminars');
            }
            if (!$this->uploaded_pdf($draftitemid)) {
                throw new \moodle_exception('notapdf', 'annotatepdfseminars');
            }
            get_file_storage()->delete_area_files($this->cm->context->id, 'mod_annotatepdfseminars', self::FILEAREA, $id);
            file_save_draft_area_files(
                $draftitemid,
                $this->cm->context->id,
                'mod_annotatepdfseminars',
                self::FILEAREA,
                $id,
                ['subdirs' => 0, 'maxfiles' => 1]
            );
        }
        $title = trim($title);
        $DB->update_record(self::TABLE, (object) [
            'id' => $id,
            'title' => $title === '' ? $document->title : $title,
            'timemodified' => time(),
        ]);
    }

    /**
     * Whether a Document's PDF can still be replaced: only while it has no Annotations, not even placeholders.
     *
     * @param int $id The Document's id.
     * @return bool
     */
    public function can_replace_pdf(int $id): bool {
        global $DB;

        return !$DB->record_exists(annotations::TABLE, ['documentid' => $id]);
    }

    /**
     * Whether a Document can be deleted: only while it has no Annotations, not even placeholders.
     *
     * @param int $id The Document's id.
     * @return bool
     */
    public function can_delete(int $id): bool {
        return $this->can_replace_pdf($id);
    }

    /**
     * Delete a Document and its PDF, while no one has annotated it.
     *
     * @param int $id The Document's id.
     */
    public function delete(int $id): void {
        global $DB;

        require_capability('mod/annotatepdfseminars:managedocuments', $this->cm->context);
        $document = $this->get($id);
        if (!$this->can_delete($id)) {
            throw new \moodle_exception('documenthasannotations', 'annotatepdfseminars');
        }
        get_file_storage()->delete_area_files($this->cm->context->id, 'mod_annotatepdfseminars', self::FILEAREA, $id);
        $DB->delete_records(self::TABLE, ['id' => $id]);
        event\document_deleted::create([
            'objectid' => $id,
            'context' => $this->cm->context,
            'other' => ['title' => $document->title],
        ])->trigger();
    }

    /**
     * Move a Document one place earlier or later in the list.
     *
     * @param int $id The Document's id.
     * @param int $direction -1 to move it earlier, 1 to move it later.
     */
    public function move(int $id, int $direction): void {
        global $DB;

        require_capability('mod/annotatepdfseminars:managedocuments', $this->cm->context);
        $this->get($id);
        // Number every Document by its current place, so earlier Documents stored at the same position sort cleanly.
        $order = array_map('intval', array_keys($DB->get_records(
            self::TABLE,
            ['activityid' => $this->cm->instance],
            'sortorder, id',
            'id'
        )));
        $from = array_search($id, $order, true);
        $to = $from + ($direction < 0 ? -1 : 1);
        if ($to < 0 || $to >= count($order)) {
            return;
        }
        [$order[$from], $order[$to]] = [$order[$to], $order[$from]];
        foreach ($order as $position => $documentid) {
            $DB->set_field(self::TABLE, 'sortorder', $position + 1, ['id' => $documentid]);
        }
    }

    /**
     * List the Activity's Documents, in order; hidden ones only for people who can manage Documents.
     *
     * @return \stdClass[] The Documents, as a list.
     */
    public function list(): array {
        global $DB;

        $conditions = ['activityid' => $this->cm->instance];
        if (!$this->can_see_hidden()) {
            $conditions['hidden'] = 0;
        }
        return array_values($DB->get_records(self::TABLE, $conditions, 'sortorder, id'));
    }
}
