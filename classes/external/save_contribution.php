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
 * External function to create or update a student contribution.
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
 * Creates or updates a contribution in a portfolio chapter.
 */
class save_contribution extends external_api {

    public static function execute_parameters(): external_function_parameters {
        return new external_function_parameters(array(
            'portafoliomauriid' => new external_value(PARAM_INT, 'portafoliomauri instance id'),
            'chapterid' => new external_value(PARAM_INT, 'chapter id'),
            'title' => new external_value(PARAM_TEXT, 'contribution title'),
            'content' => new external_value(PARAM_RAW, 'contribution content'),
            'contentformat' => new external_value(PARAM_INT, 'content format', VALUE_DEFAULT, FORMAT_HTML),
            'contributionid' => new external_value(PARAM_INT, 'existing contribution id (0 to create)', VALUE_DEFAULT, 0),
            'hidden' => new external_value(PARAM_INT, 'hidden flag (0 or 1)', VALUE_DEFAULT, 0),
            'shared' => new external_value(PARAM_INT, 'shared flag (0 or 1)', VALUE_DEFAULT, 0),
            'contentdraftitemid' => new external_value(PARAM_INT, 'draft item id for embedded files', VALUE_DEFAULT, 0),
            'attachmentdraftitemid' => new external_value(PARAM_INT, 'draft item id for attachments', VALUE_DEFAULT, 0),
        ));
    }

    public static function execute(
        int $portafoliomauriid,
        int $chapterid,
        string $title,
        string $content,
        int $contentformat = FORMAT_HTML,
        int $contributionid = 0,
        int $hidden = 0,
        int $shared = 0,
        int $contentdraftitemid = 0,
        int $attachmentdraftitemid = 0
    ): array {
        global $DB, $CFG, $USER;

        require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');
        require_once($CFG->libdir . '/filelib.php');

        $params = self::validate_parameters(self::execute_parameters(), array(
            'portafoliomauriid' => $portafoliomauriid,
            'chapterid' => $chapterid,
            'title' => $title,
            'content' => $content,
            'contentformat' => $contentformat,
            'contributionid' => $contributionid,
            'hidden' => $hidden,
            'shared' => $shared,
            'contentdraftitemid' => $contentdraftitemid,
            'attachmentdraftitemid' => $attachmentdraftitemid,
        ));

        $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $params['portafoliomauriid']), '*', MUST_EXIST);
        list($course, $cm) = get_course_and_cm_from_instance($portafoliomauri, 'portafoliomauri');

        $context = \context_module::instance($cm->id);
        self::validate_context($context);
        require_capability('mod/portafoliomauri:submitportfolio', $context);

        $chapter = $DB->get_record('portafoliomauri_chapters', array(
            'id' => $params['chapterid'],
            'portafoliomauriid' => $portafoliomauri->id,
        ), '*', MUST_EXIST);

        if ($chapter->userid && $chapter->userid != $USER->id) {
            throw new \moodle_exception('notyourchapter', 'mod_portafoliomauri');
        }
        if ($chapter->hidden) {
            require_capability('mod/portafoliomauri:viewhiddenchapters', $context);
        }

        $now = time();
        $isnew = empty($params['contributionid']);
        $sharedvalue = (!empty($portafoliomauri->peersharing) && empty($chapter->userid) && !empty($params['shared'])) ? 1 : 0;
        $hiddenvalue = !empty($params['hidden']) ? 1 : 0;

        if ($isnew) {
            $record = (object)array(
                'chapterid' => $chapter->id,
                'portafoliomauriid' => $portafoliomauri->id,
                'pagenum' => 0,
                'subchapter' => 0,
                'title' => $params['title'],
                'content' => $params['content'],
                'contentformat' => $params['contentformat'],
                'hidden' => $hiddenvalue,
                'timecreated' => $now,
                'timemodified' => $now,
                'userid' => $USER->id,
                'shared' => $sharedvalue,
            );
            $record->id = $DB->insert_record('portafoliomauri_contribs', $record);
        } else {
            $record = $DB->get_record('portafoliomauri_contribs', array(
                'id' => $params['contributionid'],
                'chapterid' => $chapter->id,
                'portafoliomauriid' => $portafoliomauri->id,
                'userid' => $USER->id,
            ), '*', MUST_EXIST);
            $record->title = $params['title'];
            $record->content = $params['content'];
            $record->contentformat = $params['contentformat'];
            $record->hidden = $hiddenvalue;
            $record->shared = $sharedvalue;
            $record->timemodified = $now;
            $DB->update_record('portafoliomauri_contribs', $record);
        }

        if (!empty($params['contentdraftitemid'])) {
            $editoroptions = array('noclean' => false, 'subdirs' => true, 'maxfiles' => -1, 'maxbytes' => 0, 'context' => $context);
            $record->content = file_save_draft_area_files(
                $params['contentdraftitemid'],
                $context->id,
                'mod_portafoliomauri',
                'contribution',
                $record->id,
                $editoroptions,
                $record->content
            );
            $DB->set_field('portafoliomauri_contribs', 'content', $record->content, array('id' => $record->id));
        }

        if (!empty($params['attachmentdraftitemid'])) {
            $attachmentoptions = array('subdirs' => false, 'maxfiles' => 99, 'maxbytes' => $course->maxbytes);
            file_save_draft_area_files(
                $params['attachmentdraftitemid'],
                $context->id,
                'mod_portafoliomauri',
                'attachment',
                $record->id,
                $attachmentoptions
            );
        }

        if ($isnew) {
            \mod_portafoliomauri\event\contribution_created::create_from_contribution($portafoliomauri, $context, $record)->trigger();

            if (!empty($portafoliomauri->notifyaddentry)) {
                $graders = get_users_by_capability($context, 'mod/portafoliomauri:gradeportafoliomauris');
                if ($graders) {
                    $notifyurl = new \moodle_url('/mod/portafoliomauri/viewcontribute.php', array(
                        'id' => $cm->id,
                        'chapterid' => $chapter->id,
                        'userid' => $USER->id,
                    ));
                    $subj = get_string('notifyaddentry_subject', 'mod_portafoliomauri', fullname($USER));
                    $info = (object)array(
                        'course' => format_string($course->fullname),
                        'portfolio' => format_string($portafoliomauri->name),
                        'username' => fullname($USER),
                        'chapter' => format_string($chapter->title),
                        'link' => $notifyurl->out(false),
                    );
                    $messagetext = get_string('notifyaddentry_body', 'mod_portafoliomauri', $info);
                    $info->link = \html_writer::link($notifyurl, $notifyurl->out(false));
                    $messagehtml = nl2br(get_string('notifyaddentry_body', 'mod_portafoliomauri', $info));

                    $eventdata = new \core\message\message();
                    $eventdata->component = 'mod_portafoliomauri';
                    $eventdata->name = 'addentry';
                    $eventdata->userfrom = \core_user::get_noreply_user();
                    $eventdata->subject = $subj;
                    $eventdata->fullmessage = $messagetext;
                    $eventdata->fullmessageformat = FORMAT_PLAIN;
                    $eventdata->fullmessagehtml = $messagehtml;
                    $eventdata->smallmessage = $messagetext;
                    $eventdata->courseid = $course->id;
                    foreach ($graders as $grader) {
                        $eventdata->userto = $grader;
                        message_send($eventdata);
                    }
                }
            }
        } else {
            \mod_portafoliomauri\event\contribution_updated::create_from_contribution($portafoliomauri, $context, $record)->trigger();
        }

        portafoliomauri_automatic_grading($portafoliomauri, (int)$USER->id);
        portafoliomauri_update_completion($course, $cm, (int)$USER->id);

        return array(
            'contributionid' => (int)$record->id,
            'warnings' => array(),
        );
    }

    public static function execute_returns(): external_single_structure {
        return new external_single_structure(array(
            'contributionid' => new external_value(PARAM_INT, 'Saved contribution id'),
            'warnings' => new external_warnings(),
        ));
    }
}
