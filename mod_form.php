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
        $this->add_action_buttons();
    }

    /**
     * Add the "write at least N Replies" completion rule.
     *
     * @return string[] The names of the form elements holding the rule.
     */
    public function add_completion_rules() {
        $mform = $this->_form;
        $suffix = $this->get_suffix();

        $enabled = 'completionrepliesenabled' . $suffix;
        $replies = 'completionreplies' . $suffix;
        $group = 'completionrepliesgroup' . $suffix;
        $mform->addGroup([
            $mform->createElement('checkbox', $enabled, '', get_string('completionrepliesenabled', 'annotatepdfseminars')),
            $mform->createElement('text', $replies, get_string('completionreplies', 'annotatepdfseminars'), ['size' => 3]),
        ], $group, '', ' ', false);
        $mform->setType($replies, PARAM_INT);
        $mform->hideIf($replies, $enabled, 'notchecked');
        return [$group];
    }

    /**
     * Whether the "write replies" rule is switched on in submitted data.
     *
     * @param array $data The submitted data.
     * @return bool
     */
    public function completion_rule_enabled($data) {
        $suffix = $this->get_suffix();
        return !empty($data['completionrepliesenabled' . $suffix]) && (int) $data['completionreplies' . $suffix] > 0;
    }

    /**
     * Store no Reply requirement unless the rule is on and completion is automatic.
     *
     * @param stdClass $data The submitted data.
     */
    public function data_postprocessing($data) {
        parent::data_postprocessing($data);
        if (!empty($data->completionunlocked)) {
            $suffix = $this->get_suffix();
            $automatic = ($data->{'completion' . $suffix} ?? 0) == COMPLETION_TRACKING_AUTOMATIC;
            if (empty($data->{'completionrepliesenabled' . $suffix}) || !$automatic) {
                $data->{'completionreplies' . $suffix} = 0;
            }
        }
    }

    /**
     * Prepare the completion fields: the "write replies" rule, and manual completion for new Activities.
     *
     * New Activities are completed manually unless an admin has set a default completion: Moodle fills a new
     * activity's completion from the course or site default, falling back to "none" when neither exists, and
     * this replaces only that fallback.
     *
     * @param array $defaultvalues The form's initial values, passed by reference.
     */
    public function data_preprocessing(&$defaultvalues) {
        global $DB, $SITE;

        // The "write replies" rule is ticked when a number is stored, and offers 2 when first ticked.
        $suffix = $this->get_suffix();
        $defaultvalues['completionrepliesenabled' . $suffix] = empty($defaultvalues['completionreplies' . $suffix]) ? 0 : 1;
        if (empty($defaultvalues['completionreplies' . $suffix])) {
            $defaultvalues['completionreplies' . $suffix] = 2;
        }

        if (!empty($this->_instance)) {
            return;
        }
        $moduleid = $DB->get_field('modules', 'id', ['name' => 'annotatepdfseminars'], MUST_EXIST);
        [$insql, $params] = $DB->get_in_or_equal([$this->current->course, $SITE->id], SQL_PARAMS_NAMED);
        $params['module'] = $moduleid;
        if (!$DB->record_exists_select('course_completion_defaults', "module = :module AND course $insql", $params)) {
            $defaultvalues['completion'] = COMPLETION_TRACKING_MANUAL;
        }
    }
}
