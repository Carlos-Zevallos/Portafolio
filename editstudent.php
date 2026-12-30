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
 * Edit portafoliomauri student chapter
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 SYNERGY LEARNING / Manolescu Dorel based on book module
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(dirname(__FILE__).'/../../config.php');
require_once(dirname(__FILE__).'/locallib.php');
require_once(dirname(__FILE__).'/edit_studentform.php');

global $DB, $PAGE, $USER, $OUTPUT;

$cmid = required_param('cmid', PARAM_INT); // Portafoliomauri Course Module ID.
$chapterid = optional_param('id', 0, PARAM_INT); // Chapter ID.
$pagenum = optional_param('pagenum', 0, PARAM_INT);
$subchapter = optional_param('subchapter', 0, PARAM_BOOL);

$cm = get_coursemodule_from_id('portafoliomauri', $cmid, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, false, $cm);

$context = context_module::instance($cm->id);

$PAGE->set_url('/mod/portafoliomauri/editstudent.php', array(
                                                        'cmid' => $cmid, 'id' => $chapterid, 'pagenum' => $pagenum,
                                                        'subchapter' => $subchapter, 'userid' => $USER->id
                                                   ));
$PAGE->set_pagelayout('admin'); // This is a bloody hack!

$allowuser = portafoliomauri_get_collaborative_status($portafoliomauri);
if (!$allowuser) {
    require_capability('mod/portafoliomauri:edit', $context);
} else {
    require_capability('mod/portafoliomauri:view', $context);
}

    if ($chapterid) {
        $chapter = $DB->get_record('portafoliomauri_chapters', array('id' => $chapterid, 'portafoliomauriid' => $portafoliomauri->id,
                                                                 'userid' => $USER->id), '*', MUST_EXIST);
    } else {
        $chapter = new stdClass();
        $chapter->id = null;
        $chapter->subchapter = $subchapter;
        $chapter->pagenum = $pagenum + 1;
    }
    $chapter->cmid = $cm->id;

    $options = array('noclean' => false, 'subdirs' => true, 'maxfiles' => -1, 'maxbytes' => 0, 'context' => $context);
    $chapter = file_prepare_standard_editor($chapter, 'content', $options, $context, 'mod_portafoliomauri', 'chapter', $chapter->id);

    $mform = new portafoliomauri_chapter_editstudent_form(null, array('chapter' => $chapter, 'options' => $options));

    // If data submitted, then process and store.
    if ($mform->is_cancelled()) {
        if (empty($chapter->id)) {
            redirect("viewportafoliomauri.php?id=$cm->id");
        } else {
            redirect("viewportafoliomauri.php?id=$cm->id&chapterid=$chapter->id");
        }

    } else if ($data = $mform->get_data()) {

        if ($data->id) {
            // Store the files.
            $data->timemodified = time();
            $data = file_postupdate_standard_editor($data, 'content', $options, $context, 'mod_portafoliomauri', 'chapter', $data->id);
            $DB->update_record('portafoliomauri_chapters', $data);

        } else {
            // Adding new chapter.
            $data->portafoliomauriid = $portafoliomauri->id;
            $data->hidden = 0;
            $data->timecreated = time();
            $data->timemodified = time();
            $data->importsrc = '';
            $data->content = ''; // Updated later.
            $data->contentformat = FORMAT_HTML; // Updated later.
            $data->userid = $USER->id;

            // Make room for new page.
            $sql = "UPDATE {portafoliomauri_chapters}
                   SET pagenum = pagenum + 1
                 WHERE portafoliomauriid = ? AND pagenum >= ? AND userid = ? ";
            $DB->execute($sql, array($portafoliomauri->id, $data->pagenum, $data->userid));

            $data->id = $DB->insert_record('portafoliomauri_chapters', $data);

            // Store the files.
            $data = file_postupdate_standard_editor($data, 'content', $options, $context, 'mod_portafoliomauri', 'chapter', $data->id);
            $DB->update_record('portafoliomauri_chapters', $data);
        }

        portafoliomauri_preload_userchapters($portafoliomauri); // Fix structure.
        redirect("viewportafoliomauri.php?id=$cm->id&chapterid=$data->id&useredit=1");
    }

    // Otherwise fill and print the form.
    $PAGE->set_title(format_string($portafoliomauri->name));
    $PAGE->add_body_class('mod_portafoliomauri');
    $PAGE->set_heading(format_string($course->fullname));

    echo $OUTPUT->header();
    echo $OUTPUT->heading(format_string($portafoliomauri->name));

    $mform->display();

echo $OUTPUT->footer();

