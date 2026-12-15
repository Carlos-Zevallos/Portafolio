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
 * Web service functions and service definitions for mod_portafoliomauri.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$functions = array(
    'mod_portafoliomauri_get_portfolios_by_courses' => array(
        'classname'     => \mod_portafoliomauri\external\get_portfolios_by_courses::class,
        'methodname'    => 'execute',
        'description'   => 'Returns a list of portfolio instances in the given courses.',
        'type'          => 'read',
        'capabilities'  => 'mod/portafoliomauri:view',
        'ajax'          => true,
        'services'      => array(MOODLE_OFFICIAL_MOBILE_SERVICE, 'mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_view_portfolio' => array(
        'classname'     => \mod_portafoliomauri\external\view_portfolio::class,
        'methodname'    => 'execute',
        'description'   => 'Trigger the course module viewed event and update completion view state.',
        'type'          => 'write',
        'capabilities'  => 'mod/portafoliomauri:view',
        'ajax'          => true,
        'services'      => array(MOODLE_OFFICIAL_MOBILE_SERVICE, 'mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_get_chapters' => array(
        'classname'     => \mod_portafoliomauri\external\get_chapters::class,
        'methodname'    => 'execute',
        'description'   => 'Returns the chapters and subchapters of a portfolio activity.',
        'type'          => 'read',
        'capabilities'  => 'mod/portafoliomauri:view',
        'ajax'          => true,
        'services'      => array(MOODLE_OFFICIAL_MOBILE_SERVICE, 'mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_get_contributions' => array(
        'classname'     => \mod_portafoliomauri\external\get_contributions::class,
        'methodname'    => 'execute',
        'description'   => 'Returns contributions for a portfolio chapter.',
        'type'          => 'read',
        'capabilities'  => 'mod/portafoliomauri:view',
        'ajax'          => true,
        'services'      => array(MOODLE_OFFICIAL_MOBILE_SERVICE, 'mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_save_contribution' => array(
        'classname'     => \mod_portafoliomauri\external\save_contribution::class,
        'methodname'    => 'execute',
        'description'   => 'Creates or updates a student contribution in a portfolio chapter.',
        'type'          => 'write',
        'capabilities'  => 'mod/portafoliomauri:submitportfolio',
        'ajax'          => true,
        'services'      => array(MOODLE_OFFICIAL_MOBILE_SERVICE, 'mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_delete_contribution' => array(
        'classname'     => \mod_portafoliomauri\external\delete_contribution::class,
        'methodname'    => 'execute',
        'description'   => 'Deletes an existing student contribution and its files.',
        'type'          => 'write',
        'capabilities'  => 'mod/portafoliomauri:submitportfolio',
        'ajax'          => true,
        'services'      => array(MOODLE_OFFICIAL_MOBILE_SERVICE, 'mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_get_submissions' => array(
        'classname'     => \mod_portafoliomauri\external\get_submissions::class,
        'methodname'    => 'execute',
        'description'   => 'Returns student portfolio submission statuses and grades for graders.',
        'type'          => 'read',
        'capabilities'  => 'mod/portafoliomauri:viewportafoliomauris',
        'ajax'          => true,
        'services'      => array('mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_grade_submission' => array(
        'classname'     => \mod_portafoliomauri\external\grade_submission::class,
        'methodname'    => 'execute',
        'description'   => 'Grades and provides feedback for a student portfolio submission.',
        'type'          => 'write',
        'capabilities'  => 'mod/portafoliomauri:gradeportafoliomauris',
        'ajax'          => true,
        'services'      => array('mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_get_institutional_accounts' => array(
        'classname'     => \mod_portafoliomauri\external\get_institutional_accounts::class,
        'methodname'    => 'execute',
        'description'   => 'Returns institutional accounts configured by the teacher and Moodle Portfolios status.',
        'type'          => 'read',
        'capabilities'  => 'mod/portafoliomauri:viewportafoliomauris',
        'ajax'          => true,
        'services'      => array('mod_portafoliomauri_service'),
    ),
    'mod_portafoliomauri_save_institutional_account' => array(
        'classname'     => \mod_portafoliomauri\external\save_institutional_account::class,
        'methodname'    => 'execute',
        'description'   => 'Saves and validates a teacher institutional account for portfolio downloads.',
        'type'          => 'write',
        'capabilities'  => 'mod/portafoliomauri:viewportafoliomauris',
        'ajax'          => true,
        'services'      => array('mod_portafoliomauri_service'),
    ),
);

$services = array(
    'Portafolio Mauri Web Service' => array(
        'functions' => array(
            'mod_portafoliomauri_get_portfolios_by_courses',
            'mod_portafoliomauri_view_portfolio',
            'mod_portafoliomauri_get_chapters',
            'mod_portafoliomauri_get_contributions',
            'mod_portafoliomauri_save_contribution',
            'mod_portafoliomauri_delete_contribution',
            'mod_portafoliomauri_get_submissions',
            'mod_portafoliomauri_grade_submission',
            'mod_portafoliomauri_get_institutional_accounts',
            'mod_portafoliomauri_save_institutional_account',
        ),
        'shortname' => 'mod_portafoliomauri_service',
        'restrictedusers' => 0,
        'enabled' => 1,
    ),
);
