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
 * portafoliomauri plugin settings
 *
 * @package    mod_portafoliomauri
 * @copyright  2004-2011 Petr Skoda  {@link http://skodak.org}
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();
global $CFG;

if ($ADMIN->fulltree) {
    require_once($CFG->dirroot . '/mod/portafoliomauri/lib.php');

    $options = portafoliomauri_get_numbering_types();

    $settings->add(new admin_setting_configmultiselect(
        'portafoliomauri/numberingoptions',
        get_string('numberingoptions', 'mod_portafoliomauri'),
        get_string('numberingoptions_help', 'mod_portafoliomauri'),
        array_keys($options),
        $options
    ));

    $settings->add(new admin_setting_configcheckbox(
        'portafoliomauri/contributioncount',
        get_string('contributioncount', 'mod_portafoliomauri'),
        get_string('contributioncount_desc', 'mod_portafoliomauri'),
        0
    ));

    // Modedit defaults.
    $settings->add(new admin_setting_heading(
        'portafoliomaurimodeditdefaults',
        get_string('modeditdefaults', 'admin'),
        get_string('condifmodeditdefaults', 'admin')
    ));

    $settings->add(new admin_setting_configselect(
        'portafoliomauri/numbering',
        get_string('numbering', 'mod_portafoliomauri'),
        '',
        PORTAFOLIOMAURI_NUM_NUMBERS,
        $options
    ));

    // Institutional account settings for teacher downloads & Moodle Portfolios.
    $settings->add(new admin_setting_heading(
        'portafoliomauriinstitutionalheading',
        get_string('institutionalsettings', 'mod_portafoliomauri'),
        get_string('institutionalsettings_desc', 'mod_portafoliomauri')
    ));

    $settings->add(new admin_setting_configcheckbox(
        'portafoliomauri/blockfreemail',
        get_string('blockfreemail', 'mod_portafoliomauri'),
        get_string('blockfreemail_desc', 'mod_portafoliomauri'),
        1
    ));

    $settings->add(new admin_setting_configtext(
        'portafoliomauri/institutionaldomains',
        get_string('institutionaldomains', 'mod_portafoliomauri'),
        get_string('institutionaldomains_desc', 'mod_portafoliomauri'),
        '',
        PARAM_TEXT
    ));

    $settings->add(new admin_setting_configcheckbox(
        'portafoliomauri/requireinstitutional',
        get_string('requireinstitutional', 'mod_portafoliomauri'),
        get_string('requireinstitutional_desc', 'mod_portafoliomauri'),
        0
    ));
}
