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

namespace mod_annotatepdfseminars\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

/**
 * Form for adding a Document to an Activity, or editing one.
 *
 * Custom data: cmid; and when editing, documentid and canreplace (whether its PDF may still be replaced).
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class add_document extends \moodleform {
    /**
     * Define the form's fields.
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
        $mform->setType('id', PARAM_INT);
        $editing = !empty($this->_customdata['documentid']);
        if ($editing) {
            $mform->addElement('hidden', 'documentid', $this->_customdata['documentid']);
            $mform->setType('documentid', PARAM_INT);
        }

        $mform->addElement('text', 'title', get_string('documenttitle', 'annotatepdfseminars'), ['size' => 64]);
        $mform->setType('title', PARAM_TEXT);
        $mform->addRule('title', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('title', 'documenttitle', 'annotatepdfseminars');

        if ($editing && empty($this->_customdata['canreplace'])) {
            $mform->addElement(
                'static',
                'pdflocked',
                get_string('documentpdf', 'annotatepdfseminars'),
                get_string('pdflocked', 'annotatepdfseminars')
            );
        } else {
            $mform->addElement(
                'filemanager',
                'pdf',
                get_string('documentpdf', 'annotatepdfseminars'),
                null,
                ['subdirs' => 0, 'maxfiles' => 1, 'accepted_types' => ['.pdf']]
            );
            if (!$editing) {
                $mform->addRule('pdf', null, 'required', null, 'client');
            } else {
                $mform->addHelpButton('pdf', 'replacepdf', 'annotatepdfseminars');
            }
        }

        $this->add_action_buttons();
    }
}
