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
 * Form for adding/editing a teacher institutional account.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

use mod_portafoliomauri\institutional_account;

/**
 * Institutional account form for teachers.
 */
class mod_portafoliomauri_institutional_account_form extends moodleform {

    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'institutionalheader', get_string('addinstitutionalaccount', 'mod_portafoliomauri'));

        $mform->addElement('hidden', 'id', $this->_customdata['cmid']);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('hidden', 'accountid', 0);
        $mform->setType('accountid', PARAM_INT);

        $mform->addElement('text', 'accountemail', get_string('institutionalemail', 'mod_portafoliomauri'), array('size' => 45));
        $mform->setType('accountemail', PARAM_EMAIL);
        $mform->addRule('accountemail', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('accountemail', 'institutionalemail', 'mod_portafoliomauri');

        $mform->addElement('text', 'accountname', get_string('institutionalaccountname', 'mod_portafoliomauri'), array('size' => 45));
        $mform->setType('accountname', PARAM_TEXT);

        $mform->addElement('text', 'institution', get_string('institutionname', 'mod_portafoliomauri'), array('size' => 45));
        $mform->setType('institution', PARAM_TEXT);

        $providers = institutional_account::get_providers();
        $mform->addElement('select', 'provider', get_string('institutionalprovider', 'mod_portafoliomauri'), $providers);
        $mform->setDefault('provider', 'institutional');
        $mform->addHelpButton('provider', 'institutionalprovider', 'mod_portafoliomauri');

        $mform->addElement('advcheckbox', 'isdefault', get_string('setdefaultaccount', 'mod_portafoliomauri'));
        $mform->setDefault('isdefault', 1);

        $this->add_action_buttons(true, get_string('saveinstitutionalaccount', 'mod_portafoliomauri'));
    }

    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        $email = trim((string)($data['accountemail'] ?? ''));
        list($valid, $errkey, $errdata) = institutional_account::validate_email($email);
        if (!$valid) {
            $component = ($errkey === 'invalidemail') ? 'moodle' : 'mod_portafoliomauri';
            $errors['accountemail'] = get_string($errkey, $component, $errdata);
        }

        return $errors;
    }
}
