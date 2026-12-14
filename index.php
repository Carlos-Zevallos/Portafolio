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
 * This page lists all the instances of portafoliomauri in a particular course
 *
 * @package    mod_portafoliomauri
 * @copyright  2004-2011 Petr Skoda  {@link http://skodak.org}
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');

$id = required_param('id', PARAM_INT); // Course ID.
global $DB, $PAGE, $OUTPUT;

$course = $DB->get_record('course', array('id' => $id), '*', MUST_EXIST);

require_course_login($course, true);
$PAGE->set_pagelayout('incourse');

$strportafoliomauris = get_string('modulenameplural', 'mod_portafoliomauri');
$strsectionname = get_string('sectionname', 'format_' . $course->format);
$strname = get_string('name');
$strintro = get_string('moduleintro');
$strlastmodified = get_string('lastmodified');

$PAGE->set_url('/mod/portafoliomauri/index.php', array('id' => $course->id));
$PAGE->set_title($course->shortname . ': ' . $strportafoliomauris);
$PAGE->set_heading($course->fullname);
$PAGE->navbar->add($strportafoliomauris);
echo $OUTPUT->header();

\mod_portafoliomauri\event\course_module_instance_list_viewed::create_from_course($course)->trigger();

if (!$portafoliomauris = get_all_instances_in_course('portafoliomauri', $course)) {
    notice(get_string('thereareno', 'moodle', $strportafoliomauris), new moodle_url('/course/view.php', array('id' => $course->id)));
    die;
}

$sections = array();
$usesections = course_format_uses_sections($course->format);
$modinfo = get_fast_modinfo($course);
if ($usesections) {
    $sections = $modinfo->get_section_info_all();
}

$table = new html_table();
$table->attributes['class'] = 'generaltable mod_index';

if ($usesections) {
    $table->head = array($strsectionname, $strname, $strintro);
    $table->align = array('center', 'left', 'left');
} else {
    $table->head = array($strlastmodified, $strname, $strintro);
    $table->align = array('left', 'left', 'left');
}

$currentsection = '';
foreach ($portafoliomauris as $portafoliomauri) {
    $cm = $modinfo->get_cm($portafoliomauri->coursemodule);
    if ($usesections) {
        $printsection = '';
        if ($portafoliomauri->section !== $currentsection) {
            if ($portafoliomauri->section) {
                $printsection = get_section_name($course, $sections[$portafoliomauri->section]);
            }
            if ($currentsection !== '') {
                $table->data[] = 'hr';
            }
            $currentsection = $portafoliomauri->section;
        }
    } else {
        $printsection = '<span class="smallinfo">' . userdate($portafoliomauri->timemodified) . '</span>';
    }

    $class = $portafoliomauri->visible ? '' : 'class="dimmed"';

    $table->data[] = array(
        $printsection,
        "<a $class href=\"viewportafoliomauri.php?id=$cm->id\">" . format_string($portafoliomauri->name) . '</a>',
        format_module_intro('portafoliomauri', $portafoliomauri, $cm->id),
    );
}

echo html_writer::table($table);
echo $OUTPUT->footer();
