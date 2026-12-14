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
 * Delete portafoliomauri user chapter
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');
global $DB, $PAGE, $USER, $OUTPUT;

$id = required_param('id', PARAM_INT); // Course Module ID.
$chapterid = required_param('chapterid', PARAM_INT); // Chapter ID.
$confirm = optional_param('confirm', 0, PARAM_BOOL);

$cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, false, $cm);
require_sesskey();

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:view', $context);

$PAGE->set_url('/mod/portafoliomauri/deleteuserchapter.php', array('id' => $id, 'chapterid' => $chapterid));

$chapter = $DB->get_record('portafoliomauri_chapters', array(
    'id' => $chapterid,
    'portafoliomauriid' => $portafoliomauri->id,
    'userid' => $USER->id,
), '*', MUST_EXIST);

$PAGE->set_title(format_string($portafoliomauri->name));
$PAGE->add_body_class('mod_portafoliomauri');
$PAGE->set_heading(format_string($course->fullname));

if ($confirm) {
    $fs = get_file_storage();
    if (!$chapter->subchapter) {
        $chapters = $DB->get_records(
            'portafoliomauri_chapters',
            array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $USER->id),
            'pagenum',
            'id, subchapter'
        );
        $found = false;
        foreach ($chapters as $ch) {
            if ($ch->id == $chapter->id) {
                $found = true;
            } else if ($found && $ch->subchapter) {
                $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'chapter', $ch->id);
                portafoliomauri_delete_user_contributions($ch->id, $USER->id, $portafoliomauri->id);
                $DB->delete_records('portafoliomauri_chapters', array('id' => $ch->id, 'userid' => $USER->id));
            } else if ($found) {
                break;
            }
        }
    }

    $fs->delete_area_files($context->id, 'mod_portafoliomauri', 'chapter', $chapter->id);
    portafoliomauri_delete_user_contributions($chapter->id, $USER->id, $portafoliomauri->id);
    $DB->delete_records('portafoliomauri_chapters', array('id' => $chapter->id, 'userid' => $USER->id));

    portafoliomauri_preload_userchapters($portafoliomauri);
    portafoliomauri_update_completion($course, $cm, $USER->id);

    redirect(new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cm->id, 'useredit' => 1)));
}

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($portafoliomauri->name));

if ($chapter->subchapter) {
    $strconfirm = get_string('confchapterdelete', 'mod_portafoliomauri');
} else {
    $strconfirm = get_string('confchapterdeleteall', 'mod_portafoliomauri');
}
echo '<br />';
$continue = new moodle_url('/mod/portafoliomauri/deleteuserchapter.php', array(
    'id' => $cm->id,
    'chapterid' => $chapter->id,
    'confirm' => 1,
    'sesskey' => sesskey(),
));
$cancel = new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cm->id, 'chapterid' => $chapter->id));
$chaptertitle = format_string($chapter->title, true, array('context' => $context));
echo $OUTPUT->confirm("<strong>{$chaptertitle}</strong><p>{$strconfirm}</p>", $continue, $cancel);

echo $OUTPUT->footer();
