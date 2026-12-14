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
 * External function to delete a student contribution.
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

/**
 * Deletes an existing student contribution.
 */
class delete_contribution extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'contributionid' => new external_value(PARAM_INT, 'contribution id to delete'),
        ));
    }

    public static function execute(int $contributionid): array {
        global $DB, $CFG, $USER;

        require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');

        $params = self::validate_parameters(self::execute_parameters(), array(
            'contributionid' => $contributionid,
        ));

        $contribution = $DB->get_record('portafoliomauri_contribs', array('id' => $params['contributionid']), '*', MUST_EXIST);
        $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $contribution->portafoliomauriid), '*', MUST_EXIST);
        list($course, $cm) = get_course_and_cm_from_instance($portafoliomauri, 'portafoliomauri');

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:submitportfolio', $context);

        if ((int)$contribution->userid !== (int)$USER->id) {
            throw new \moodle_exception('invalidcontributionid', 'mod_portafoliomauri');
        }

        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'contribution', $contribution->id);
        $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'attachment', $contribution->id);

        $DB->delete_records('portafoliomauri_contribs', array('id' => $contribution->id));

        \mod_portafoliomauri\event\contribution_deleted::create_from_contribution($portafoliomauri, $context, $contribution)->trigger();
        portafoliomauri_automatic_grading($portafoliomauri, (int)$contribution->userid);
        portafoliomauri_update_completion($course, $cm, (int)$contribution->userid);

        return array(
            'status' => true,
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'status' => new external_value(PARAM_BOOL, 'true if deleted'),
            'warnings' => new external_warnings(),
        ));
    }
}
