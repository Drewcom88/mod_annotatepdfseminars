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
 * Settings form for mod_annotatepdfseminars.
 *
 * @package    mod_annotatepdfseminars
 * @copyright  2026 Obline Education <https://obline.org>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/course/moodleform_mod.php');

/**
 * Settings form for a Seminar reading Activity.
 */
class mod_annotatepdfseminars_mod_form extends moodleform_mod {
    /**
     * Define the form's fields.
     */
    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'general', get_string('general', 'form'));
        $mform->addElement('text', 'name', get_string('name'), ['size' => '64']);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $this->standard_intro_elements();

        $mform->addElement('header', 'availability', get_string('availability'));
        $mform->addElement(
            'date_time_selector',
            'timeclose',
            get_string('timeclose', 'annotatepdfseminars'),
            ['optional' => true]
        );
        $mform->addHelpButton('timeclose', 'timeclose', 'annotatepdfseminars');

        $this->standard_coursemodule_elements();

        // Students mark a new Activity complete themselves unless the Teacher chooses otherwise.
        if (empty($this->_instance) && $mform->elementExists('completion')) {
            $mform->setDefault('completion', COMPLETION_TRACKING_MANUAL);
        }

        $this->add_action_buttons();
    }
}
