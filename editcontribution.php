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
 * Edit contribution
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
global $CFG, $DB, $PAGE, $OUTPUT, $USER;
require_once(__DIR__ . '/locallib.php');
require_once(__DIR__ . '/editcontribution_form.php');

$cmid = required_param('id', PARAM_INT); // CMID.
$contributionid = optional_param('contributionid', 0, PARAM_INT);
$chapterid = required_param('chapterid', PARAM_INT); // Chapter ID.
$action = optional_param('action', null, PARAM_ALPHA);

$cm = get_coursemodule_from_id('portafoliomauri', $cmid, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

$url = new moodle_url('/mod/portafoliomauri/editcontribution.php', array('id' => $cm->id, 'chapterid' => $chapterid));
if ($action) {
    $url->param('action', $action);
}
if ($contributionid) {
    $url->param('contributionid', $contributionid);
}
$PAGE->set_url($url);

require_login($course, false, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:submitportfolio', $context);

$maxfiles = 99;
$maxbytes = $course->maxbytes;

$chapters = portafoliomauri_preload_chapters($portafoliomauri);
$additionalchapters = portafoliomauri_preload_userchapters($portafoliomauri);
if ($additionalchapters) {
    $chapters = $chapters + $additionalchapters;
}

$chapter = $DB->get_record('portafoliomauri_chapters', array('id' => $chapterid, 'portafoliomauriid' => $portafoliomauri->id), '*', MUST_EXIST);
if ($chapter->userid && $chapter->userid != $USER->id) {
    throw new moodle_exception('notyourchapter', 'mod_portafoliomauri');
}

if ($chapter->hidden) {
    require_capability('mod/portafoliomauri:viewhiddenchapters', $context);
}

portafoliomauri_add_fake_block($chapters, $chapter, $portafoliomauri, $cm, 0, 0);

$editoroptions = array('noclean' => true, 'subdirs' => true, 'maxfiles' => -1, 'maxbytes' => 0, 'context' => $context);
$attachmentoptions = array('subdirs' => false, 'maxfiles' => $maxfiles, 'maxbytes' => $maxbytes);

$contribution = null;
if ($contributionid) {
    $contribution = $DB->get_record('portafoliomauri_contribs', array(
        'id' => $contributionid,
        'chapterid' => $chapterid,
        'userid' => $USER->id,
    ), '*', MUST_EXIST);
    $formdata = clone($contribution);
    $formdata = file_prepare_standard_editor(
        $formdata,
        'content',
        $editoroptions,
        $context,
        'mod_portafoliomauri',
        'contribution',
        $formdata->id
    );
    $formdata = file_prepare_standard_filemanager(
        $formdata,
        'attachment',
        $attachmentoptions,
        $context,
        'mod_portafoliomauri',
        'attachment',
        $formdata->id
    );
    $formdata->contributionid = $formdata->id;
} else {
    $formdata = new stdClass();
}
$formdata->id = $cm->id;
$formdata->chapterid = $chapter->id;

$PAGE->set_title(format_string($portafoliomauri->name));
$PAGE->add_body_class('mod_portafoliomauri');
$PAGE->set_heading(format_string($course->fullname));

$redir = new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cm->id, 'chapterid' => $chapter->id));

if ($action) {
    if (!$contribution) {
        throw new moodle_exception('invalidcontributionid', 'mod_portafoliomauri', $redir);
    }

    if ($action == 'delete') {
        if (optional_param('confirm', false, PARAM_BOOL)) {
            require_sesskey();

            $fs = get_file_storage();
            $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'contribution', $contribution->id);
            $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'attachment', $contribution->id);

            $DB->delete_records('portafoliomauri_contribs', array('id' => $contribution->id));

            \mod_portafoliomauri\event\contribution_deleted::create_from_contribution($portafoliomauri, $context, $contribution)->trigger();
            portafoliomauri_automatic_grading($portafoliomauri, $contribution->userid);
            portafoliomauri_update_completion($course, $cm, $contribution->userid);

            redirect($redir);
        } else {
            $title = format_string($contribution->title, true, array('context' => $context));
            $msg = get_string('confcontribdelete', 'mod_portafoliomauri');
            $msg = "<strong>{$title}</strong><p>$msg</p>";
            $continue = new moodle_url($PAGE->url, array('confirm' => 1, 'sesskey' => sesskey()));

            echo $OUTPUT->header();
            echo $OUTPUT->heading(format_string($portafoliomauri->name));
            echo $OUTPUT->confirm($msg, $continue, $redir);
            echo $OUTPUT->footer();
            die();
        }
    } else if ($action == 'show') {
        require_sesskey();
        if ($contribution->hidden) {
            $DB->set_field('portafoliomauri_contribs', 'hidden', 0, array('id' => $contribution->id));
            portafoliomauri_update_completion($course, $cm, $contribution->userid);
        }
        redirect($redir);
    } else if ($action == 'hide') {
        require_sesskey();
        if (!$contribution->hidden) {
            $DB->set_field('portafoliomauri_contribs', 'hidden', 1, array('id' => $contribution->id));
            portafoliomauri_update_completion($course, $cm, $contribution->userid);
        }
        redirect($redir);
    } else if ($action == 'share') {
        require_sesskey();
        if (!$contribution->shared) {
            $DB->set_field('portafoliomauri_contribs', 'shared', 1, array('id' => $contribution->id));
        }
        redirect($redir);
    } else if ($action == 'unshare') {
        require_sesskey();
        if ($contribution->shared) {
            $DB->set_field('portafoliomauri_contribs', 'shared', 0, array('id' => $contribution->id));
        }
        redirect($redir);
    }
}

$custom = array('editoroptions' => $editoroptions, 'attachmentoptions' => $attachmentoptions);
$mform = new mod_portafoliomauri_contribution_edit_form(null, $custom);
$mform->set_data($formdata);

if ($mform->is_cancelled()) {
    redirect($redir);
} else if ($data = $mform->get_data()) {
    $isnew = !$contributionid;
    $sendnotification = false;
    if ($isnew) {
        $ins = (object)array(
            'chapterid' => $chapter->id,
            'portafoliomauriid' => $portafoliomauri->id,
            'pagenum' => 0,
            'subchapter' => 0,
            'title' => '',
            'content' => '',
            'contentformat' => FORMAT_HTML,
            'hidden' => 0,
            'timecreated' => time(),
            'timemodified' => 0,
            'userid' => $USER->id,
        );
        $contributionid = $DB->insert_record('portafoliomauri_contribs', $ins);

        if (!empty($portafoliomauri->notifyaddentry)) {
            $sendnotification = true;
        }
    }

    $data->id = $contributionid;
    $data->timemodified = time();
    $data = file_postupdate_standard_editor(
        $data,
        'content',
        $editoroptions,
        $context,
        'mod_portafoliomauri',
        'contribution',
        $contributionid
    );
    $data = file_postupdate_standard_filemanager(
        $data,
        'attachment',
        $attachmentoptions,
        $context,
        'mod_portafoliomauri',
        'attachment',
        $contributionid
    );
    $DB->update_record('portafoliomauri_contribs', $data);

    $savedcontrib = $DB->get_record('portafoliomauri_contribs', array('id' => $contributionid), '*', MUST_EXIST);
    if ($isnew) {
        \mod_portafoliomauri\event\contribution_created::create_from_contribution($portafoliomauri, $context, $savedcontrib)->trigger();
    } else {
        \mod_portafoliomauri\event\contribution_updated::create_from_contribution($portafoliomauri, $context, $savedcontrib)->trigger();
    }

    portafoliomauri_automatic_grading($portafoliomauri, $USER->id);
    portafoliomauri_update_completion($course, $cm, $USER->id);

    if ($sendnotification) {
        $graders = get_users_by_capability($context, 'mod/portafoliomauri:gradeportafoliomauris');
        if ($graders) {
            $notifyurl = new moodle_url('/mod/portafoliomauri/viewcontribute.php', array(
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
            $info->link = html_writer::link($notifyurl, $notifyurl->out(false));
            $messagehtml = nl2br(get_string('notifyaddentry_body', 'mod_portafoliomauri', $info));

            $eventdata = new \core\message\message();
            $eventdata->component = 'mod_portafoliomauri';
            $eventdata->name = 'addentry';
            $eventdata->userfrom = core_user::get_noreply_user();
            $eventdata->userto = null;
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

    redirect($redir);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($portafoliomauri->name));

echo $OUTPUT->box_start('generalbox portafoliomauri_content');
if (!$portafoliomauri->customtitles) {
    $hidden = $chapter->hidden ? 'dimmed_text' : '';
    if (!$chapter->subchapter) {
        $currtitle = portafoliomauri_get_chapter_title($chapter->id, $chapters, $portafoliomauri, $context);
        echo '<p class="portafoliomauri_chapter_title ' . $hidden . '">' . $currtitle . '</p>';
    } else {
        $currtitle = portafoliomauri_get_chapter_title((int)$chapters[$chapter->id]->parent, $chapters, $portafoliomauri, $context);
        $currsubtitle = portafoliomauri_get_chapter_title($chapter->id, $chapters, $portafoliomauri, $context);
        echo '<p class="portafoliomauri_chapter_title ' . $hidden . '">' . $currtitle . '<br />' . $currsubtitle . '</p>';
    }
}

$chaptertext = file_rewrite_pluginfile_urls($chapter->content, 'pluginfile.php', $context->id, 'mod_portafoliomauri', 'chapter', $chapter->id);
echo format_text($chaptertext, $chapter->contentformat, array('noclean' => true, 'context' => $context));
echo '<br />';
echo $OUTPUT->box_end();
$mform->display();
echo '<br />';
echo $OUTPUT->footer();
