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
 * portafoliomauri view page
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');

global $CFG, $DB, $USER, $OUTPUT, $PAGE;
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/gradelib.php');

$id = optional_param('id', 0, PARAM_INT); // Course Module ID.
$bid = optional_param('b', 0, PARAM_INT); // Portafoliomauri id.
$edit = optional_param('edit', -1, PARAM_BOOL); // Edit mode.

if ($id) {
    $cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);
} else {
    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $bid), '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('portafoliomauri', $portafoliomauri->id, 0, false, MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
    $id = $cm->id;
}

require_course_login($course, true, $cm);

$chapters = portafoliomauri_preload_chapters($portafoliomauri);
$additionalchapters = portafoliomauri_preload_userchapters($portafoliomauri);
if ($additionalchapters) {
    $chapters = $chapters + $additionalchapters;
}

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:view', $context);

$allowedit = has_capability('mod/portafoliomauri:edit', $context);
$allowcontribute = has_capability('mod/portafoliomauri:submitportfolio', $context);
$allowreport = has_capability('report/outline:view', $context->get_course_context());

if ($allowedit) {
    if ($edit != -1 && confirm_sesskey()) {
        $USER->editing = $edit;
    } else if (isset($USER->editing)) {
        $edit = $USER->editing;
    } else {
        $edit = 0;
    }
} else {
    $edit = 0;
}

if (!empty($portafoliomauri->skipintro) && $allowcontribute && !$allowedit) {
    redirect(new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cm->id)));
}

$PAGE->set_url('/mod/portafoliomauri/view.php', array('id' => $cm->id));

\mod_portafoliomauri\event\course_module_viewed::create_from_portafoliomauri($portafoliomauri, $context)->trigger();

$completion = new completion_info($course);
$completion->set_module_viewed($cm);

$PAGE->set_title(format_string($portafoliomauri->name));
$PAGE->add_body_class('mod_portafoliomauri');
$PAGE->set_heading(format_string($course->fullname));

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($portafoliomauri->name));
echo $OUTPUT->box_start('generalbox portafoliomauri_content');

echo format_module_intro('portafoliomauri', $portafoliomauri, $cm->id);

if ($allowedit) {
    $usersportafoliomauris = portafoliomauri_get_portafoliomauris_number($portafoliomauri->id, $cm->id);
    echo html_writer::start_tag('div', array('class' => 'portafoliomauriteacher'));
    echo '<br />';
    $templateurl = new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cm->id));
    echo $OUTPUT->single_button($templateurl, get_string('viewtemplate', 'mod_portafoliomauri'), 'get');

    echo '<br />';
    echo html_writer::link(
        new moodle_url('/mod/portafoliomauri/submissions.php', array('id' => $cm->id)),
        get_string('submitedporto', 'mod_portafoliomauri') . ' ' . $usersportafoliomauris
    );
    echo html_writer::end_tag('div');
} else if ($allowcontribute) {
    $usercontribution = portafoliomauri_get_user_contribution_status($portafoliomauri->id, $USER->id);
    if ($usercontribution) {
        $usergrade = grade_get_grades($course->id, 'mod', 'portafoliomauri', $portafoliomauri->id, $USER->id);
        $userfinalgrade = null;
        $gradeitemgrademax = 0;
        if (!empty($usergrade->items) && isset($usergrade->items[0]->grades[$USER->id])) {
            $gradeitemgrademax = (float)$usergrade->items[0]->grademax;
            $userfinalgrade = $usergrade->items[0]->grades[$USER->id];
        }

        echo html_writer::start_tag('div', array('class' => 'portafoliomauriupdated'));
        echo '<br />';
        echo $OUTPUT->single_button(
            new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cm->id)),
            get_string('continuecontrib', 'mod_portafoliomauri'),
            'get'
        );
        if ($allowreport && !empty($portafoliomauri->myactivitylink)) {
            $reporturl = new moodle_url(
                '/report/outline/user.php',
                array('id' => $USER->id, 'course' => $course->id, 'mode' => 'outline')
            );
            echo $OUTPUT->single_button($reporturl, get_string('courseoverview', 'mod_portafoliomauri'), 'get');
        }
        echo '<br />';
        echo get_string('lastupdated', 'mod_portafoliomauri') . userdate($usercontribution);
        echo '<br />';
        echo get_string('chapternumber', 'mod_portafoliomauri') . count($chapters);
        echo '<br /><br />';
        if ($userfinalgrade && !is_null($userfinalgrade->grade) && is_numeric($userfinalgrade->grade)) {
            $pct = ($gradeitemgrademax > 0) ? round(((float)$userfinalgrade->grade / $gradeitemgrademax) * 100, 2) . '%' : '';
            echo get_string('usergraded', 'mod_portafoliomauri') . number_format((float)$userfinalgrade->grade, 2) .
                ' (' . $userfinalgrade->str_long_grade . ')' . ($pct ? ' - ' . $pct : '');
            echo '<br />';
            if (!empty($userfinalgrade->feedback)) {
                echo get_string('usergradefeedback', 'mod_portafoliomauri') . format_text($userfinalgrade->feedback, FORMAT_HTML);
            }
        } else if ($userfinalgrade && !empty($userfinalgrade->feedback)) {
            echo get_string('usergradefeedback', 'mod_portafoliomauri') . format_text($userfinalgrade->feedback, FORMAT_HTML);
        }
        echo '<br />';
        echo html_writer::end_tag('div');
    } else {
        echo html_writer::start_tag('div', array('class' => 'portafoliomauriupdated'));
        echo '<br />';
        echo $OUTPUT->single_button(
            new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cm->id)),
            get_string('startcontrib', 'mod_portafoliomauri'),
            'get'
        );
        echo '<br />';
        echo get_string('chapternumber', 'mod_portafoliomauri') . ' ' . count($chapters);
        echo '<br />';
        echo html_writer::end_tag('div');
    }
}

echo $OUTPUT->box_end();
echo $OUTPUT->footer();
