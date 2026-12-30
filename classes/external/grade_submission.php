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
 * External function to grade a student portfolio submission.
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
 * Grades a student portfolio and optionally records feedback in the gradebook.
 */
class grade_submission extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'portafoliomauriid' => new external_value(PARAM_INT, 'portafoliomauri instance id'),
            'userid' => new external_value(PARAM_INT, 'student user id'),
            'grade' => new external_value(PARAM_FLOAT, 'grade value (-1 to clear)'),
            'feedback' => new external_value(PARAM_RAW, 'grader feedback', VALUE_DEFAULT, ''),
            'feedbackformat' => new external_value(PARAM_INT, 'feedback format', VALUE_DEFAULT, FORMAT_HTML),
        ));
    }

    public static function execute(
        int $portafoliomauriid,
        int $userid,
        float $grade,
        string $feedback = '',
        int $feedbackformat = FORMAT_HTML
    ): array {
        global $DB, $CFG, $USER;

        require_once($CFG->dirroot . '/mod/portafoliomauri/lib.php');
        require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');
        require_once($CFG->libdir . '/gradelib.php');

        $params = self::validate_parameters(self::execute_parameters(), array(
            'portafoliomauriid' => $portafoliomauriid,
            'userid' => $userid,
            'grade' => $grade,
            'feedback' => $feedback,
            'feedbackformat' => $feedbackformat,
        ));

        $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $params['portafoliomauriid']), '*', MUST_EXIST);
        list($course, $cm) = get_course_and_cm_from_instance($portafoliomauri, 'portafoliomauri');

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:gradeportafoliomauris', $context);
        portafoliomauri_require_group_access($cm, $course, $context, (int)$params['userid']);

        $DB->get_record('user', array('id' => $params['userid'], 'deleted' => 0), 'id', MUST_EXIST);

        $gradeobj = (object)array(
            'userid' => $params['userid'],
            'usermodified' => $USER->id,
            'rawgrade' => ($params['grade'] < 0) ? null : $params['grade'],
            'feedback' => clean_param($params['feedback'], PARAM_CLEANHTML),
            'feedbackformat' => $params['feedbackformat'],
        );

        portafoliomauri_grade_item_update($portafoliomauri, array($params['userid'] => $gradeobj));
        \mod_portafoliomauri\event\portfolio_graded::create_for_user($portafoliomauri, $context, $params['userid'])->trigger();

        return array(
            'status' => true,
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'status' => new external_value(PARAM_BOOL, 'true if graded'),
            'warnings' => new external_warnings(),
        ));
    }
}
