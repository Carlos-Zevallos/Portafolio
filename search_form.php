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
 * Search and options forms for submissions table
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel (based on portafoliomauri module)
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

class portafoliomauri_search_form extends moodleform {

    public function definition() {
        $mform = $this->_form;

        $mform->addElement('text', 'username', get_string('name', 'mod_portafoliomauri'), array('size' => '30'));
        $mform->setType('username', PARAM_TEXT);
        $mform->addElement('hidden', 'id', $this->_customdata['id']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'tab', $this->_customdata['tab']);
        $mform->setType('tab', PARAM_ALPHA);

        $mform->addElement('submit', 'submitbutton', get_string('search'));
    }
}

class portafoliomauri_options_form extends moodleform {

    public function definition() {
        $mform = $this->_form;

        $mform->addElement('header', 'qgprefs', get_string('optionalsettings', 'mod_portafoliomauri'));

        $mform->addElement('hidden', 'id', $this->_customdata['id']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'tab', $this->_customdata['tab']);
        $mform->setType('tab', PARAM_ALPHA);
        $mform->addElement('hidden', 'updatepref', 1);
        $mform->setType('updatepref', PARAM_BOOL);

        $mform->addElement('text', 'perpage', get_string('pagesize', 'mod_portafoliomauri'), array('size' => 3));
        $mform->setType('perpage', PARAM_INT);
        $mform->setDefault('perpage', $this->_customdata['perpage'] ?? 10);

        $mform->addElement('checkbox', 'quickgrade', get_string('quickgrade', 'mod_portafoliomauri'));
        $mform->setDefault('quickgrade', $this->_customdata['quickgrade'] ?? 0);
        $mform->addHelpButton('quickgrade', 'quickgrade', 'mod_portafoliomauri');

        $mform->addElement('submit', 'savepreferences', get_string('savepreferences'));
    }
}
