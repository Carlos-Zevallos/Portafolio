<?php
// This file is part of portafoliomauri module for Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Instance add/edit form
 *
 * @package    mod_portafoliomauri
 * @copyright  2004-2011 Petr Skoda  {@link http://skodak.org}
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');
require_once($CFG->dirroot . '/course/moodleform_mod.php');

class mod_portafoliomauri_mod_form extends moodleform_mod {

    public function definition() {
        global $CFG;

        $mform = $this->_form;
        $config = get_config('portafoliomauri');

        $mform->addElement('header', 'general', get_string('general', 'form'));

        $mform->addElement('text', 'name', get_string('name'), array('size' => '64'));
        if (!empty($CFG->formatstringstriptags)) {
            $mform->setType('name', PARAM_TEXT);
        } else {
            $mform->setType('name', PARAM_CLEANHTML);
        }
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addRule('name', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->standard_intro_elements(get_string('summary'));

        $alloptions = portafoliomauri_get_numbering_types();
        $allowed = explode(',', (string)($config->numberingoptions ?? '0,1,2,3'));
        $options = array();
        foreach ($allowed as $type) {
            if (isset($alloptions[$type])) {
                $options[$type] = $alloptions[$type];
            }
        }
        if ($this->current->instance) {
            if (!isset($options[$this->current->numbering]) && isset($alloptions[$this->current->numbering])) {
                $options[$this->current->numbering] = $alloptions[$this->current->numbering];
            }
        }
        $mform->addElement('select', 'numbering', get_string('numbering', 'portafoliomauri'), $options);
        $mform->addHelpButton('numbering', 'numbering', 'mod_portafoliomauri');
        $mform->setDefault('numbering', $config->numbering ?? PORTAFOLIOMAURI_NUM_NUMBERS);

        $mform->addElement('checkbox', 'printing', get_string('printing', 'portafoliomauri'));
        $mform->addHelpButton('printing', 'printing', 'mod_portafoliomauri');
        $mform->setDefault('printing', 0);

        $mform->addElement('checkbox', 'customtitles', get_string('customtitles', 'portafoliomauri'));
        $mform->addHelpButton('customtitles', 'customtitles', 'mod_portafoliomauri');
        $mform->setDefault('customtitles', 0);

        $mform->addElement('selectyesno', 'collapsesubchapters', get_string('collapsesubchapters', 'portafoliomauri'));
        $mform->setDefault('collapsesubchapters', 0);

        $mform->addElement('selectyesno', 'peersharing', get_string('peersharing', 'portafoliomauri'));
        $mform->addHelpButton('peersharing', 'peersharing', 'mod_portafoliomauri');
        $mform->setDefault('peersharing', 1);

        $mform->addElement('selectyesno', 'timeofday', get_string('showtimeofday', 'portafoliomauri'));
        $mform->setDefault('timeofday', 0);

        $mform->addElement('selectyesno', 'displayoutline', get_string('displayoutline', 'portafoliomauri'));
        $mform->addHelpButton('displayoutline', 'displayoutline', 'mod_portafoliomauri');
        $mform->setDefault('displayoutline', 1);

        $mform->addElement('selectyesno', 'participantadd', get_string('participantadd', 'portafoliomauri'));
        $mform->setDefault('participantadd', 1);

        $mform->addElement('text', 'chapternumber', get_string('chapternumberinit', 'portafoliomauri'));
        $mform->addRule('chapternumber', get_string('required'), 'required', null, 'client');
        $mform->setDefault('chapternumber', 1);
        $mform->setType('chapternumber', PARAM_INT);
        $mform->addRule('chapternumber', get_string('err_numeric', 'form'), 'numeric', null, 'client');
        $mform->addRule('chapternumber', get_string('err_nonzero', 'form'), 'nonzero', null, 'client');
        $mform->addRule('chapternumber', get_string('err_positivenumber', 'mod_portafoliomauri'), 'regex', '/^[1-9][0-9]*$/', 'client');

        $mform->addElement('checkbox', 'publishnotification', get_string('publishnotification', 'portafoliomauri'));
        $mform->setDefault('publishnotification', 0);

        $mform->addElement('selectyesno', 'notifyaddentry', get_string('notifyaddentry', 'portafoliomauri'));
        $mform->setDefault('notifyaddentry', 0);

        $mform->addElement('selectyesno', 'automaticgrading', get_string('automaticgrading', 'portafoliomauri'));
        $mform->setDefault('automaticgrading', 0);

        $mform->addElement('selectyesno', 'skipintro', get_string('skipintro', 'portafoliomauri'));
        $mform->setDefault('skipintro', 0);

        $mform->addElement('selectyesno', 'myactivitylink', get_string('myactivitylink', 'portafoliomauri'));
        $mform->setDefault('myactivitylink', 1);

        if (portafoliomauri_include_klassenbuchtrainer()) {
            $mform->addElement('selectyesno', 'klassenbuchtrainer', get_string('klassenbuchtrainer', 'portafoliomauri'));
            $mform->addHelpButton('klassenbuchtrainer', 'klassenbuchtrainer', 'mod_portafoliomauri');
            $mform->setDefault('klassenbuchtrainer', 0);
        } else {
            $mform->addElement('hidden', 'klassenbuchtrainer', 0);
            $mform->setType('klassenbuchtrainer', PARAM_INT);
        }

        $this->standard_grading_coursemodule_elements();
        $this->standard_coursemodule_elements();
        $this->add_action_buttons();
    }

    /**
     * Add custom completion rules to the form.
     *
     * @return array
     */
    public function add_completion_rules(): array {
        $mform = $this->_form;
        $suffix = $this->get_suffix();

        $enabledname = 'completioncontributionsenabled' . $suffix;
        $countname = 'completioncontributions' . $suffix;
        $groupname = 'completioncontributionsgroup' . $suffix;

        $group = array();
        $group[] = $mform->createElement('checkbox', $enabledname, '', get_string('completioncontributions', 'mod_portafoliomauri'));
        $group[] = $mform->createElement('text', $countname, '', array('size' => 3));
        $mform->setType($countname, PARAM_INT);
        $mform->addGroup($group, $groupname, get_string('completioncontributionsgroup', 'mod_portafoliomauri'), array(' '), false);
        $mform->disabledIf($countname, $enabledname, 'notchecked');
        $mform->setDefault($countname, 1);

        return array($groupname);
    }

    /**
     * Determine whether custom completion rule is enabled.
     *
     * @param array $data
     * @return bool
     */
    public function completion_rule_enabled($data): bool {
        $suffix = $this->get_suffix();
        $enabledname = 'completioncontributionsenabled' . $suffix;
        $countname = 'completioncontributions' . $suffix;

        return (!empty($data[$enabledname]) && !empty($data[$countname]) && (int)$data[$countname] > 0);
    }

    /**
     * Preprocess form default values.
     *
     * @param array $defaultvalues
     * @return void
     */
    public function data_preprocessing(&$defaultvalues): void {
        parent::data_preprocessing($defaultvalues);

        $suffix = $this->get_suffix();
        $enabledname = 'completioncontributionsenabled' . $suffix;
        $countname = 'completioncontributions' . $suffix;

        $defaultvalues[$enabledname] = !empty($defaultvalues['completioncontributions']) ? 1 : 0;
        if (empty($defaultvalues['completioncontributions'])) {
            $defaultvalues[$countname] = 1;
        } else if ($suffix !== '') {
            $defaultvalues[$countname] = $defaultvalues['completioncontributions'];
        }
    }

    /**
     * Normalize submitted completion data.
     *
     * @return object|null
     */
    public function get_data() {
        $data = parent::get_data();
        if (!$data) {
            return null;
        }

        $suffix = $this->get_suffix();
        $enabledname = 'completioncontributionsenabled' . $suffix;
        $countname = 'completioncontributions' . $suffix;

        if (!empty($data->completionunlocked)) {
            $autocompletion = !empty($data->{'completion' . $suffix}) &&
                (int)$data->{'completion' . $suffix} === COMPLETION_TRACKING_AUTOMATIC;
            if (!$autocompletion || empty($data->$enabledname)) {
                $data->completioncontributions = 0;
                $data->completioncontributionsenabled = 0;
            } else {
                $data->completioncontributions = max(1, (int)($data->$countname ?? 1));
                $data->completioncontributionsenabled = 1;
            }
        }

        return $data;
    }

    public function definition_after_data() {
        parent::definition_after_data();

        $mform = $this->_form;
        if ($mform->elementExists('update') && $mform->getElementValue('update')) {
            if ($mform->elementExists('klassenbuchtrainer')) {
                $mform->hardFreeze('klassenbuchtrainer');
            }
        }
    }
}
