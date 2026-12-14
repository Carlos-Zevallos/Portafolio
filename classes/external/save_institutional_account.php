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
 * External function to add or update a teacher institutional account.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_function_parameters;
use core_external\external_single_structure;
use core_external\external_value;
use core_external\external_warnings;
use mod_portafoliomauri\institutional_account;

/**
 * Saves an institutional account for the current teacher after validating domain rules.
 */
class save_institutional_account extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'cmid' => new external_value(PARAM_INT, 'course module id'),
            'accountemail' => new external_value(PARAM_EMAIL, 'institutional email address'),
            'accountname' => new external_value(PARAM_TEXT, 'display name', VALUE_DEFAULT, ''),
            'provider' => new external_value(PARAM_ALPHANUMEXT, 'provider key', VALUE_DEFAULT, 'institutional'),
            'institution' => new external_value(PARAM_TEXT, 'institution name', VALUE_DEFAULT, ''),
            'isdefault' => new external_value(PARAM_BOOL, 'set as default account', VALUE_DEFAULT, true),
            'accountid' => new external_value(PARAM_INT, 'existing account id (0 to create)', VALUE_DEFAULT, 0),
        ));
    }

    public static function execute(
        int $cmid,
        string $accountemail,
        string $accountname = '',
        string $provider = 'institutional',
        string $institution = '',
        bool $isdefault = true,
        int $accountid = 0
    ): array {
        global $USER;

        $params = self::validate_parameters(self::execute_parameters(), array(
            'cmid' => $cmid,
            'accountemail' => $accountemail,
            'accountname' => $accountname,
            'provider' => $provider,
            'institution' => $institution,
            'isdefault' => $isdefault,
            'accountid' => $accountid,
        ));

        $context = \context_module::instance($params['cmid']);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:viewportafoliomauris', $context);

        $record = institutional_account::save_account((int)$USER->id, (object)array(
            'id' => $params['accountid'],
            'accountemail' => $params['accountemail'],
            'accountname' => $params['accountname'],
            'provider' => $params['provider'],
            'institution' => $params['institution'],
            'isdefault' => $params['isdefault'] ? 1 : 0,
        ));

        return array(
            'accountid' => (int)$record->id,
            'accountemail' => (string)$record->accountemail,
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'accountid' => new external_value(PARAM_INT, 'Saved institutional account id'),
            'accountemail' => new external_value(PARAM_EMAIL, 'Validated institutional email'),
            'warnings' => new external_warnings(),
        ));
    }
}
