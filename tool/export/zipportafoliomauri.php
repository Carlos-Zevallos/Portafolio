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
 * portafoliomauri export zip
 *
 * @package    portafoliomauritool_export
 * @copyright  2015 Synergy Learning
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @author     Phil Lello <phil@dunlop-lello.uk>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/filestorage/zip_archive.php');
require_once($CFG->dirroot . '/mod/portafoliomauri/tool/export/locallib.php');

global $CFG, $DB, $USER, $PAGE;

$id = required_param('id', PARAM_INT); // Course Module ID.
$chapterid = optional_param('chapterid', 0, PARAM_INT); // Chapter ID.
$userid = optional_param('userid', 0, PARAM_INT); // Target student user ID (0 = current user).

$cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

require_course_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:view', $context);
require_capability('portafoliomauritool/print:print', $context);

$targetuserid = $userid ? $userid : (int)$USER->id;
$institutionalaccount = null;
if ($targetuserid !== (int)$USER->id) {
    require_capability('mod/portafoliomauri:viewportafoliomauris', $context);
    $institutionalaccount = \mod_portafoliomauri\institutional_account::enforce_if_required((int)$USER->id, $cm->id, true);
} else {
    $institutionalaccount = \mod_portafoliomauri\institutional_account::get_default_account((int)$USER->id);
}
$targetuser = $DB->get_record('user', array('id' => $targetuserid), '*', MUST_EXIST);

if ($chapterid) {
    $chapter = $DB->get_record('portafoliomauri_chapters', array(
        'id' => $chapterid,
        'portafoliomauriid' => $portafoliomauri->id,
    ), '*', MUST_EXIST);
    if ($chapter->userid && $chapter->userid != $targetuserid) {
        throw new moodle_exception('notyourchapter', 'mod_portafoliomauri');
    }
} else {
    $chapter = false;
}

$PAGE->set_url('/mod/portafoliomauri/tool/export/zipportafoliomauri.php', array(
    'id' => $cm->id,
    'chapterid' => $chapterid,
    'userid' => $targetuserid,
));

$chapters = portafoliomauri_preload_chapters($portafoliomauri);
$additionalchapters = portafoliomauri_preload_userchapters($portafoliomauri, $targetuserid);
if ($additionalchapters) {
    $chapters = $chapters + $additionalchapters;
}

$allchapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id, 'userid' => 0), 'pagenum');
$alluserchapters = $DB->get_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $targetuserid), 'pagenum');
if ($alluserchapters) {
    $allchapters = $alluserchapters + $allchapters;
}

$workdir = make_temp_directory('mod_portafoliomauri/zipportafoliomauri');
$filename = "{$course->id}-{$portafoliomauri->id}-{$targetuserid}-{$USER->id}.zip";
$zippath = $workdir . '/' . $filename;
if (file_exists($zippath)) {
    @unlink($zippath);
}

$zipfile = new zip_archive();
$zipfile->open($zippath);

$output = '';
$output .= "<div class='portafoliomauri_name'>" . format_string($portafoliomauri->name, true, array('context' => $context)) . "</div>";

portafoliomauritool_export_add_filearea_to_zip($zipfile, $context->id, 'intro', 0);
$intro = str_replace('@@PLUGINFILE@@', 'intro', (string)$portafoliomauri->intro);
$output .= "<div class='portafoliomauri_intro'>" . format_text($intro, $portafoliomauri->introformat, array('noclean' => true, 'context' => $context)) . "</div>";

$output .= portafoliomauritool_export_get_summary($context, $course, $portafoliomauri, $targetuser, $institutionalaccount);

list($toc, $titles) = portafoliomauritool_export_get_toc($chapters, $portafoliomauri, $cm);
$output .= $toc;

$link1 = $CFG->wwwroot . '/mod/portafoliomauri/viewportafoliomauri.php?id=' . $cm->id . '&chapterid=';
$link2 = $CFG->wwwroot . '/mod/portafoliomauri/viewportafoliomauri.php?id=' . $cm->id;

foreach ($chapters as $ch) {
    if (!isset($allchapters[$ch->id])) {
        continue;
    }
    $chapter = $allchapters[$ch->id];
    if ($chapter->hidden) {
        continue;
    }

    $output .= '<div class="portafoliomauri_chapter"><a name="ch' . $ch->id . '"></a>';
    if (!$portafoliomauri->customtitles) {
        $output .= '<p class="portafoliomauri_chapter_title">' . $titles[$ch->id] . '</p>';
    }
    $content = str_replace($link1, '#ch', $chapter->content);
    $content = str_replace($link2, '#top', $content);

    portafoliomauritool_export_add_filearea_to_zip($zipfile, $context->id, 'chapter', $ch->id);
    $content = str_replace('@@PLUGINFILE@@', 'chapter', $content);
    $output .= format_text($content, $chapter->contentformat, array('noclean' => true, 'context' => $context));

    $contriblist = portafoliomauri_get_user_contributions($chapter->id, $chapter->portafoliomauriid, $targetuserid);
    if ($contriblist) {
        foreach ($contriblist as $contrib) {
            if (!empty($contrib->hidden) && $targetuserid !== (int)$USER->id) {
                continue;
            }
            $output .= portafoliomauritool_export_add_contribution($zipfile, $context, $contrib);
        }
    }
    $output .= '</div>';
}

$zipfile->add_file_from_pathname('styles.css', __DIR__ . '/styles.css');
$head = "<meta charset=\"utf-8\"><link rel='stylesheet' type='text/css' href='styles.css'>";
$html = "<!DOCTYPE html><html><head>$head</head><body>$output</body></html>";
$zipfile->add_file_from_string('index.html', $html);
$zipfile->close();

\mod_portafoliomauri\event\portfolio_exported::create_for_export($portafoliomauri, $context, $targetuserid, 'zip')->trigger();

$downloadname = clean_filename('Portfolio-' . format_string($portafoliomauri->name, true, array('context' => $context)) . '-' . fullname($targetuser)) . '.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadname . '"');
header('Content-Length: ' . filesize($zippath));
readfile($zippath);
@unlink($zippath);
