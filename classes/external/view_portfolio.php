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
 * External function to view a portfolio activity (logs view event & updates completion).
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
 * Triggers course_module_viewed (and optional chapter_viewed) events and marks module viewed.
 */
class view_portfolio extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'portafoliomauriid' => new external_value(PARAM_INT, 'portafoliomauri instance id'),
            'chapterid' => new external_value(PARAM_INT, 'optional chapter id viewed', VALUE_DEFAULT, 0),
        ));
    }

    public static function execute(int $portafoliomauriid, int $chapterid = 0): array {
        global $DB, $CFG, $USER;

        require_once($CFG->libdir . '/completionlib.php');

        $params = self::validate_parameters(self::execute_parameters(), array(
            'portafoliomauriid' => $portafoliomauriid,
            'chapterid' => $chapterid,
        ));

        $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $params['portafoliomauriid']), '*', MUST_EXIST);
        list($course, $cm) = get_course_and_cm_from_instance($portafoliomauri, 'portafoliomauri');

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:view', $context);

        \mod_portafoliomauri\event\course_module_viewed::create_from_portafoliomauri($portafoliomauri, $context)->trigger();

        if (!empty($params['chapterid'])) {
            $chapter = $DB->get_record('portafoliomauri_chapters', array(
                'id' => $params['chapterid'],
                'portafoliomauriid' => $portafoliomauri->id,
            ), '*', MUST_EXIST);
            if ($chapter->userid && $chapter->userid != $USER->id && !has_capability('mod/portafoliomauri:viewportafoliomauris', $context)) {
                throw new \moodle_exception('notyourchapter', 'mod_portafoliomauri');
            }
            if ($chapter->hidden && !has_capability('mod/portafoliomauri:viewhiddenchapters', $context)) {
                throw new \moodle_exception('errorchapter', 'mod_portafoliomauri');
            }
            \mod_portafoliomauri\event\chapter_viewed::create_from_chapter($portafoliomauri, $context, $chapter)->trigger();
        }

        $completion = new \completion_info($course);
        $completion->set_module_viewed($cm);

        return array(
            'status' => true,
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'status' => new external_value(PARAM_BOOL, 'status: true if success'),
            'warnings' => new external_warnings(),
        ));
    }
}
