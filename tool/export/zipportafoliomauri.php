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
$bulk = optional_param('bulk', 0, PARAM_BOOL); // Export all students in a single archive.
$groupid = optional_param('groupid', 0, PARAM_INT); // Optional group filter for bulk export.

$cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

require_course_login($course, true, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:view', $context);
require_capability('portafoliomauritool/print:print', $context);

if ($bulk) {
    require_sesskey();
    require_capability('mod/portafoliomauri:viewportafoliomauris', $context);
    $institutionalaccount = \mod_portafoliomauri\institutional_account::enforce_if_required((int)$USER->id, $cm->id, true);

    $PAGE->set_url('/mod/portafoliomauri/tool/export/zipportafoliomauri.php', array(
        'id' => $cm->id,
        'bulk' => 1,
        'groupid' => $groupid,
    ));

    list($zippath, $downloadname) = portafoliomauritool_export_build_bulk_zip(
        $cm,
        $course,
        $portafoliomauri,
        $institutionalaccount,
        $groupid
    );
    \mod_portafoliomauri\event\portfolio_exported::create_for_export($portafoliomauri, $context, (int)$USER->id, 'zip_bulk')->trigger();

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $downloadname . '"');
    header('Content-Length: ' . filesize($zippath));
    readfile($zippath);
    @unlink($zippath);
    exit;
}

$targetuserid = $userid ? $userid : (int)$USER->id;
$institutionalaccount = null;
if ($targetuserid !== (int)$USER->id) {
    require_capability('mod/portafoliomauri:viewportafoliomauris', $context);
    portafoliomauri_require_group_access($cm, $course, $context, $targetuserid);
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

$workdir = make_temp_directory('mod_portafoliomauri/zipportafoliomauri');
$filename = "{$course->id}-{$portafoliomauri->id}-{$targetuserid}-{$USER->id}.zip";
$zippath = $workdir . '/' . $filename;
if (file_exists($zippath)) {
    @unlink($zippath);
}

$zipfile = new zip_archive();
$zipfile->open($zippath);

portafoliomauritool_export_populate_student_zip(
    $zipfile,
    $context,
    $course,
    $portafoliomauri,
    $cm,
    $targetuser,
    $institutionalaccount,
    ''
);

$zipfile->close();

\mod_portafoliomauri\event\portfolio_exported::create_for_export($portafoliomauri, $context, $targetuserid, 'zip')->trigger();

$downloadname = clean_filename('Portfolio-' . format_string($portafoliomauri->name, true, array('context' => $context)) . '-' . fullname($targetuser)) . '.zip';
header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadname . '"');
header('Content-Length: ' . filesize($zippath));
readfile($zippath);
@unlink($zippath);
