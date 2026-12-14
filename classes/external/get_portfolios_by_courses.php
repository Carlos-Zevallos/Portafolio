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
 * External function to retrieve portafoliomauri instances by courses.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri\external;

defined('MOODLE_INTERNAL') || die();

use core_external\external_api;
use core_external\external_files;
use core_external\external_format_value;
use core_external\external_function_parameters;
use core_external\external_multiple_structure;
use core_external\external_single_structure;
use core_external\external_util;
use core_external\external_value;
use core_external\external_warnings;

/**
 * Returns a list of portfolio instances in courses the user can access.
 */
class get_portfolios_by_courses extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'courseids' => new external_multiple_structure(
                new external_value(PARAM_INT, 'Course id'),
                'Array of course ids',
                VALUE_DEFAULT,
                array()
            ),
        ));
    }

    public static function execute(array $courseids = array()): array {
        $params = self::validate_parameters(self::execute_parameters(), array('courseids' => $courseids));

        $warnings = array();
        $returned = array();

        $courses = array();
        $mycourses = external_util::validate_courses($params['courseids'], $courses);

        if (!empty($mycourses)) {
            $portafoliomauris = get_all_instances_in_courses('portafoliomauri', $mycourses);
            foreach ($portafoliomauris as $portafoliomauri) {
                $context = \context_module::instance($portafoliomauri->coursemodule);
                if (!has_capability('mod/portafoliomauri:view', $context)) {
                    continue;
                }

                $entry = array(
                    'id' => (int)$portafoliomauri->id,
                    'coursemodule' => (int)$portafoliomauri->coursemodule,
                    'course' => (int)$portafoliomauri->course,
                    'name' => external_util::format_string($portafoliomauri->name, $context),
                    'numbering' => (int)$portafoliomauri->numbering,
                    'customtitles' => (int)$portafoliomauri->customtitles,
                    'collapsesubchapters' => (int)$portafoliomauri->collapsesubchapters,
                    'grade' => (int)$portafoliomauri->grade,
                    'printing' => (int)$portafoliomauri->printing,
                    'peersharing' => (int)$portafoliomauri->peersharing,
                    'timeofday' => (int)$portafoliomauri->timeofday,
                    'displayoutline' => (int)$portafoliomauri->displayoutline,
                    'participantadd' => (int)$portafoliomauri->participantadd,
                    'chapternumber' => (int)$portafoliomauri->chapternumber,
                    'automaticgrading' => (int)$portafoliomauri->automaticgrading,
                    'skipintro' => (int)$portafoliomauri->skipintro,
                    'completioncontributions' => (int)($portafoliomauri->completioncontributions ?? 0),
                    'timemodified' => (int)$portafoliomauri->timemodified,
                    'section' => (int)$portafoliomauri->section,
                    'visible' => (int)$portafoliomauri->visible,
                );

                list($entry['intro'], $entry['introformat']) = external_util::format_text(
                    (string)$portafoliomauri->intro,
                    $portafoliomauri->introformat,
                    $context,
                    'mod_portafoliomauri',
                    'intro',
                    null
                );
                $entry['introfiles'] = external_util::get_area_files($context->id, 'mod_portafoliomauri', 'intro', false, false);

                $returned[] = $entry;
            }
        }

        return array(
            'portafoliomauris' => $returned,
            'warnings' => $warnings,
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'portafoliomauris' => new external_multiple_structure(
                new external_single_structure(array(
                    'id' => new external_value(PARAM_INT, 'Activity instance id'),
                    'coursemodule' => new external_value(PARAM_INT, 'Course module id'),
                    'course' => new external_value(PARAM_INT, 'Course id'),
                    'name' => new external_value(PARAM_RAW, 'Activity name'),
                    'intro' => new external_value(PARAM_RAW, 'Activity introduction'),
                    'introformat' => new external_format_value('intro'),
                    'introfiles' => new external_files('Files in the introduction text'),
                    'numbering' => new external_value(PARAM_INT, 'Chapter numbering type'),
                    'customtitles' => new external_value(PARAM_INT, 'Custom titles flag'),
                    'collapsesubchapters' => new external_value(PARAM_INT, 'Collapse subchapters flag'),
                    'grade' => new external_value(PARAM_INT, 'Grade scale or maximum value'),
                    'printing' => new external_value(PARAM_INT, 'Disable printing flag'),
                    'peersharing' => new external_value(PARAM_INT, 'Peer sharing enabled flag'),
                    'timeofday' => new external_value(PARAM_INT, 'Show time of day flag'),
                    'displayoutline' => new external_value(PARAM_INT, 'Display outline flag'),
                    'participantadd' => new external_value(PARAM_INT, 'Participants can add chapters flag'),
                    'chapternumber' => new external_value(PARAM_INT, 'Initial chapter number'),
                    'automaticgrading' => new external_value(PARAM_INT, 'Automatic grading enabled flag'),
                    'skipintro' => new external_value(PARAM_INT, 'Skip intro page flag'),
                    'completioncontributions' => new external_value(PARAM_INT, 'Required contributions for completion'),
                    'timemodified' => new external_value(PARAM_INT, 'Last modified timestamp'),
                    'section' => new external_value(PARAM_INT, 'Course section id'),
                    'visible' => new external_value(PARAM_INT, 'Visibility flag'),
                ))
            ),
            'warnings' => new external_warnings(),
        ));
    }
}
