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
 * External function to retrieve contributions for a portfolio chapter.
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
 * Returns contributions for a chapter respecting ownership, sharing, and grader permissions.
 */
class get_contributions extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'portafoliomauriid' => new external_value(PARAM_INT, 'portafoliomauri instance id'),
            'chapterid' => new external_value(PARAM_INT, 'chapter id'),
            'userid' => new external_value(PARAM_INT, 'target user id (0 = current user)', VALUE_DEFAULT, 0),
            'includeshared' => new external_value(PARAM_BOOL, 'include peer-shared contributions', VALUE_DEFAULT, false),
        ));
    }

    public static function execute(int $portafoliomauriid, int $chapterid, int $userid = 0, bool $includeshared = false): array {
        global $DB, $CFG, $USER;

        require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');

        $params = self::validate_parameters(self::execute_parameters(), array(
            'portafoliomauriid' => $portafoliomauriid,
            'chapterid' => $chapterid,
            'userid' => $userid,
            'includeshared' => $includeshared,
        ));

        $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $params['portafoliomauriid']), '*', MUST_EXIST);
        list($course, $cm) = get_course_and_cm_from_instance($portafoliomauri, 'portafoliomauri');

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:view', $context);

        $chapter = $DB->get_record('portafoliomauri_chapters', array(
            'id' => $params['chapterid'],
            'portafoliomauriid' => $portafoliomauri->id,
        ), '*', MUST_EXIST);

        if ($chapter->hidden && !has_capability('mod/portafoliomauri:viewhiddenchapters', $context)) {
            throw new \moodle_exception('errorchapter', 'mod_portafoliomauri');
        }

        $targetuserid = $params['userid'] ? (int)$params['userid'] : (int)$USER->id;
        $canviewothers = has_capability('mod/portafoliomauri:viewportafoliomauris', $context);
        if ($targetuserid !== (int)$USER->id && !$canviewothers) {
            require_capability('mod/portafoliomauri:viewportafoliomauris', $context);
        }
        if ($targetuserid !== (int)$USER->id) {
            portafoliomauri_require_group_access($cm, $course, $context, $targetuserid);
        }

        if ($chapter->userid && $chapter->userid != $targetuserid && !$canviewothers) {
            throw new \moodle_exception('notyourchapter', 'mod_portafoliomauri');
        }

        $showshared = !empty($params['includeshared']) && !empty($portafoliomauri->peersharing) && empty($chapter->userid);
        $records = portafoliomauri_get_user_contributions($chapter->id, $portafoliomauri->id, $targetuserid, $showshared);

        $userids = array();
        foreach ($records as $rec) {
            $userids[$rec->userid] = $rec->userid;
        }
        $users = array();
        if (!empty($userids)) {
            $namefields = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;
            $users = $DB->get_records_list('user', 'id', array_values($userids), '', 'id,' . $namefields);
        }

        $contributions = array();
        foreach ($records as $contrib) {
            // Teachers viewing another user's portfolio do not see hidden contributions unless viewing own.
            if ($targetuserid !== (int)$USER->id && $contrib->userid != $USER->id && !empty($contrib->hidden)) {
                continue;
            }

            list($content, $contentformat) = external_util::format_text(
                $contrib->content,
                $contrib->contentformat,
                $context,
                'mod_portafoliomauri',
                'contribution',
                $contrib->id
            );

            $ownername = isset($users[$contrib->userid]) ? fullname($users[$contrib->userid]) : '';

            $contributions[] = array(
                'id' => (int)$contrib->id,
                'chapterid' => (int)$contrib->chapterid,
                'portafoliomauriid' => (int)$contrib->portafoliomauriid,
                'userid' => (int)$contrib->userid,
                'userfullname' => $ownername,
                'title' => external_util::format_string($contrib->title, $context),
                'content' => $content,
                'contentformat' => $contentformat,
                'contentfiles' => external_util::get_area_files($context->id, 'mod_portafoliomauri', 'contribution', $contrib->id),
                'attachments' => external_util::get_area_files($context->id, 'mod_portafoliomauri', 'attachment', $contrib->id),
                'hidden' => (int)$contrib->hidden,
                'shared' => (int)$contrib->shared,
                'timecreated' => (int)$contrib->timecreated,
                'timemodified' => (int)$contrib->timemodified,
            );
        }

        return array(
            'contributions' => $contributions,
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'contributions' => new external_multiple_structure(
                new external_single_structure(array(
                    'id' => new external_value(PARAM_INT, 'Contribution id'),
                    'chapterid' => new external_value(PARAM_INT, 'Chapter id'),
                    'portafoliomauriid' => new external_value(PARAM_INT, 'Portfolio id'),
                    'userid' => new external_value(PARAM_INT, 'Author user id'),
                    'userfullname' => new external_value(PARAM_TEXT, 'Author full name'),
                    'title' => new external_value(PARAM_RAW, 'Contribution title'),
                    'content' => new external_value(PARAM_RAW, 'Contribution content'),
                    'contentformat' => new external_format_value('content'),
                    'contentfiles' => new external_files('Files embedded in contribution content'),
                    'attachments' => new external_files('Contribution attachment files'),
                    'hidden' => new external_value(PARAM_INT, 'Hidden flag'),
                    'shared' => new external_value(PARAM_INT, 'Shared with peers flag'),
                    'timecreated' => new external_value(PARAM_INT, 'Time created'),
                    'timemodified' => new external_value(PARAM_INT, 'Time modified'),
                ))
            ),
            'warnings' => new external_warnings(),
        ));
    }
}
