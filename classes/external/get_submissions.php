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
 * External function to retrieve student submissions and grades for a portfolio.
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

/**
 * Returns student submissions, contribution counts, and gradebook grades for teachers/graders.
 */
class get_submissions extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'portafoliomauriid' => new external_value(PARAM_INT, 'portafoliomauri instance id'),
            'groupid' => new external_value(PARAM_INT, 'optional group id (0 = all accessible)', VALUE_DEFAULT, 0),
        ));
    }

    public static function execute(int $portafoliomauriid, int $groupid = 0): array {
        global $DB, $CFG;

        require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');
        require_once($CFG->libdir . '/gradelib.php');

        $params = self::validate_parameters(self::execute_parameters(), array(
            'portafoliomauriid' => $portafoliomauriid,
            'groupid' => $groupid,
        ));

        $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $params['portafoliomauriid']), '*', MUST_EXIST);
        list($course, $cm) = get_course_and_cm_from_instance($portafoliomauri, 'portafoliomauri');

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:viewportafoliomauris', $context);
        require_capability('mod/portafoliomauri:gradeportafoliomauris', $context);

        if ($params['groupid'] && groups_get_activity_groupmode($cm, $course) == SEPARATEGROUPS &&
            !has_capability('moodle/site:accessallgroups', $context) && !groups_is_member($params['groupid'], $GLOBALS['USER']->id)) {
            throw new \moodle_exception('notingroup');
        }

        $namefields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $users = get_users_by_capability(
            $context,
            'mod/portafoliomauri:submitportfolio',
            'u.id,' . $namefields,
            'u.lastname ASC, u.firstname ASC',
            '',
            '',
            $params['groupid'],
            '',
            false,
            true
        );
        $users = array_filter($users, function($user) use ($cm, $course, $context) {
            return portafoliomauri_can_access_user($cm, $course, $context, (int)$user->id);
        });

        $submissions = array();
        if (!empty($users)) {
            $userids = array_keys($users);
            $grades = grade_get_grades($course->id, 'mod', 'portafoliomauri', $portafoliomauri->id, $userids);
            $gradeitems = !empty($grades->items) ? $grades->items[0]->grades : array();

            foreach ($users as $user) {
                $contribcount = $DB->count_records('portafoliomauri_contribs', array(
                    'portafoliomauriid' => $portafoliomauri->id,
                    'userid' => $user->id,
                    'hidden' => 0,
                ));
                $lastupdated = portafoliomauri_get_user_contribution_status($portafoliomauri->id, (int)$user->id);
                $usergrade = $gradeitems[$user->id] ?? null;

                $submissions[] = array(
                    'userid' => (int)$user->id,
                    'fullname' => fullname($user),
                    'contributioncount' => (int)$contribcount,
                    'lastupdated' => (int)$lastupdated,
                    'grade' => ($usergrade && !is_null($usergrade->grade)) ? (float)$usergrade->grade : -1.0,
                    'strgrade' => ($usergrade && isset($usergrade->str_grade)) ? (string)$usergrade->str_grade : '-',
                    'feedback' => ($usergrade && !empty($usergrade->feedback)) ? (string)$usergrade->feedback : '',
                );
            }
        }

        return array(
            'submissions' => $submissions,
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'submissions' => new external_multiple_structure(
                new external_single_structure(array(
                    'userid' => new external_value(PARAM_INT, 'Student user id'),
                    'fullname' => new external_value(PARAM_TEXT, 'Student full name'),
                    'contributioncount' => new external_value(PARAM_INT, 'Visible contributions count'),
                    'lastupdated' => new external_value(PARAM_INT, 'Timestamp of last visible contribution'),
                    'grade' => new external_value(PARAM_FLOAT, 'Numeric grade (-1 if ungraded)'),
                    'strgrade' => new external_value(PARAM_TEXT, 'Formatted grade string'),
                    'feedback' => new external_value(PARAM_RAW, 'Grader feedback'),
                ))
            ),
            'warnings' => new external_warnings(),
        ));
    }
}
