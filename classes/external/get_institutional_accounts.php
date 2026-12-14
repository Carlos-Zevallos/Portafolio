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
 * External function to list teacher institutional accounts and Moodle Portfolios status.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_value;
use core_external\external_warnings;
use mod_portafoliomauri\institutional_account;

/**
 * Returns institutional accounts configured by the current teacher.
 */
class get_institutional_accounts extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'cmid' => new external_value(PARAM_INT, 'course module id'),
        ));
    }

    public static function execute(int $cmid): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), array('cmid' => $cmid));

        $context = \context_module::instance($params['cmid']);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:viewportafoliomauris', $context);

        $accounts = institutional_account::get_accounts((int)$USER->id);
        $list = array();
        foreach ($accounts as $acc) {
            $list[] = array(
                'id' => (int)$acc->id,
                'accountemail' => (string)$acc->accountemail,
                'accountname' => (string)$acc->accountname,
                'provider' => (string)$acc->provider,
                'institution' => (string)$acc->institution,
                'isdefault' => (int)$acc->isdefault,
                'timemodified' => (int)$acc->timemodified,
            );
        }

        $portfoliostatus = institutional_account::get_moodle_portfolios_status((int)$USER->id);

        return array(
            'accounts' => $list,
            'portfoliosenabled' => $portfoliostatus['enabled'],
            'portfolioplugins' => $portfoliostatus['instances'],
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'accounts' => new external_multiple_structure(
                new external_single_structure(array(
                    'id' => new external_value(PARAM_INT, 'Account record id'),
                    'accountemail' => new external_value(PARAM_EMAIL, 'Institutional email'),
                    'accountname' => new external_value(PARAM_TEXT, 'Account holder name'),
                    'provider' => new external_value(PARAM_ALPHANUMEXT, 'Provider key'),
                    'institution' => new external_value(PARAM_TEXT, 'Institution name'),
                    'isdefault' => new external_value(PARAM_INT, 'Default flag'),
                    'timemodified' => new external_value(PARAM_INT, 'Last modified timestamp'),
                ))
            ),
            'portfoliosenabled' => new external_value(PARAM_BOOL, 'Whether Moodle Portfolios are enabled on site'),
            'portfolioplugins' => new external_multiple_structure(
                new external_single_structure(array(
                    'id' => new external_value(PARAM_INT, 'Portfolio plugin instance id'),
                    'name' => new external_value(PARAM_TEXT, 'Portfolio plugin instance name'),
                    'plugin' => new external_value(PARAM_PLUGIN, 'Portfolio plugin type'),
                    'visibletouser' => new external_value(PARAM_BOOL, 'Visible to current user'),
                ))
            ),
            'warnings' => new external_warnings(),
        ));
    }
}
