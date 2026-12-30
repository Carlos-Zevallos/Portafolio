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
 * External function to retrieve chapters of a portafoliomauri instance.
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
 * Returns chapters for a portafoliomauri activity.
 */
class get_chapters extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'portafoliomauriid' => new external_value(PARAM_INT, 'portafoliomauri instance id'),
            'userid' => new external_value(PARAM_INT, 'optional user id for user-created chapters (0 = current user)', VALUE_DEFAULT, 0),
        ));
    }

    public static function execute(int $portafoliomauriid, int $userid = 0): array {
        global $DB, $CFG, $USER;

        require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');

        $params = self::validate_parameters(self::execute_parameters(), array(
            'portafoliomauriid' => $portafoliomauriid,
            'userid' => $userid,
        ));

        $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $params['portafoliomauriid']), '*', MUST_EXIST);
        list($course, $cm) = get_course_and_cm_from_instance($portafoliomauri, 'portafoliomauri');

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:view', $context);

        $targetuserid = $params['userid'] ? (int)$params['userid'] : (int)$USER->id;
        if ($targetuserid !== (int)$USER->id) {
            require_capability('mod/portafoliomauri:viewportafoliomauris', $context);
            portafoliomauri_require_group_access($cm, $course, $context, $targetuserid);
        }

        $viewhidden = has_capability('mod/portafoliomauri:viewhiddenchapters', $context);

        $chapters = portafoliomauri_preload_chapters($portafoliomauri);
        $userchapters = portafoliomauri_preload_userchapters($portafoliomauri, $targetuserid);
        if ($userchapters) {
            $chapters = $chapters + $userchapters;
        }

        $chapterrecords = array();
        if (!empty($chapters)) {
            list($insql, $inparams) = $DB->get_in_or_equal(array_keys($chapters), SQL_PARAMS_NAMED);
            $chapterrecords = $DB->get_records_select('portafoliomauri_chapters', "id $insql", $inparams);
        }

        $result = array();
        foreach ($chapters as $ch) {
            if ($ch->hidden && !$viewhidden) {
                continue;
            }
            $record = $chapterrecords[$ch->id] ?? null;
            if (!$record) {
                continue;
            }

            list($content, $contentformat) = external_util::format_text(
                $record->content,
                $record->contentformat,
                $context,
                'mod_portafoliomauri',
                'chapter',
                $record->id
            );

            $result[] = array(
                'id' => (int)$record->id,
                'portafoliomauriid' => (int)$record->portafoliomauriid,
                'pagenum' => (int)$ch->pagenum,
                'subchapter' => (int)$ch->subchapter,
                'parentid' => (int)($ch->parent ?? 0),
                'title' => external_util::format_string($record->title, $context),
                'formattedtitle' => portafoliomauri_get_chapter_title((int)$ch->id, $chapters, $portafoliomauri, $context),
                'content' => $content,
                'contentformat' => $contentformat,
                'contentfiles' => external_util::get_area_files($context->id, 'mod_portafoliomauri', 'chapter', $record->id),
                'hidden' => (int)$record->hidden,
                'userid' => (int)$record->userid,
                'timecreated' => (int)$record->timecreated,
                'timemodified' => (int)$record->timemodified,
            );
        }

        return array(
            'chapters' => $result,
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'chapters' => new external_multiple_structure(
                new external_single_structure(array(
                    'id' => new external_value(PARAM_INT, 'Chapter id'),
                    'portafoliomauriid' => new external_value(PARAM_INT, 'Portfolio id'),
                    'pagenum' => new external_value(PARAM_INT, 'Page number'),
                    'subchapter' => new external_value(PARAM_INT, 'Subchapter flag'),
                    'parentid' => new external_value(PARAM_INT, 'Parent chapter id if subchapter'),
                    'title' => new external_value(PARAM_RAW, 'Chapter title'),
                    'formattedtitle' => new external_value(PARAM_RAW, 'Numbered formatted title'),
                    'content' => new external_value(PARAM_RAW, 'Chapter instructions/content'),
                    'contentformat' => new external_format_value('content'),
                    'contentfiles' => new external_files('Files embedded in chapter content'),
                    'hidden' => new external_value(PARAM_INT, 'Hidden flag'),
                    'userid' => new external_value(PARAM_INT, 'Owner user id (0 for teacher template)'),
                    'timecreated' => new external_value(PARAM_INT, 'Time created'),
                    'timemodified' => new external_value(PARAM_INT, 'Time modified'),
                ))
            ),
            'warnings' => new external_warnings(),
        ));
    }
}
