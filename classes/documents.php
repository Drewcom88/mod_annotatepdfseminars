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
     * @param string $title The Document's title.
     * @param int $draftitemid The draft area holding the uploaded PDF.
     * @return \stdClass The new Document.
     */
    public function add(string $title, int $draftitemid): \stdClass {
        global $DB;

        require_capability('mod/annotatepdfseminars:managedocuments', $this->cm->context);
        if (!$this->draft_holds_one_pdf($draftitemid)) {
            throw new \moodle_exception('notapdf', 'annotatepdfseminars');
        }

        $now = time();
        $document = (object) [
            'activityid' => $this->cm->instance,
            'title' => $title,
            'sortorder' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
        ];
        $document->id = $DB->insert_record(self::TABLE, $document);
        file_save_draft_area_files($draftitemid, $this->cm->context->id, 'mod_annotatepdfseminars', self::FILEAREA,
            $document->id, ['subdirs' => 0, 'maxfiles' => 1]);
        return $document;
    }

    /**
     * Whether the current user's draft area holds exactly one file, and that file is a PDF by its content.
     *
     * @param int $draftitemid The draft area.
     * @return bool
     */
    private function draft_holds_one_pdf(int $draftitemid): bool {
        global $USER;

        $files = get_file_storage()->get_area_files(\context_user::instance($USER->id)->id, 'user', 'draft',
            $draftitemid, 'id', false);
        if (count($files) !== 1) {
            return false;
        }
        $handle = reset($files)->get_content_file_handle();
        $signature = fread($handle, 5);
        fclose($handle);
        return $signature === '%PDF-';
    }

    /**
     * List the Activity's Documents.
     *
     * @return \stdClass[] The Documents, as a list.
     */
    public function list(): array {
        global $DB;

        return array_values($DB->get_records(self::TABLE, ['activityid' => $this->cm->instance]));
    }
}
