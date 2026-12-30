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
 * Update grade for a student portfolio.
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

global $DB, $CFG, $PAGE, $OUTPUT, $USER;
require_once($CFG->libdir . '/gradelib.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');
require_once(__DIR__ . '/locallib.php');
require_once(__DIR__ . '/updategrade_form.php');

$id = required_param('id', PARAM_INT); // Course Module ID.
$userid = required_param('userid', PARAM_INT); // Student ID.

$cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, false, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:gradeportafoliomauris', $context);
portafoliomauri_require_group_access($cm, $course, $context, (int)$userid);

$user = $DB->get_record('user', array('id' => $userid), '*', MUST_EXIST);

$userfinalgrade = null;
$usergrade = grade_get_grades($course->id, 'mod', 'portafoliomauri', $portafoliomauri->id, $user->id);
if (!empty($usergrade->items) && isset($usergrade->items[0]->grades[$userid])) {
    $userfinalgrade = $usergrade->items[0]->grades[$userid];
}

$PAGE->set_url('/mod/portafoliomauri/updategrade.php', array('id' => $cm->id, 'userid' => $userid));

$formdata = new stdClass();
$formdata->userid = $user->id;
$formdata->id = $cm->id;
$formdata->xgrade = $userfinalgrade ? $userfinalgrade->grade : null;
$formdata->feedback = $userfinalgrade ? $userfinalgrade->feedback : null;

$custom = array(
    'course' => $course,
    'str_grade' => $userfinalgrade ? $userfinalgrade->str_grade : '',
    'user' => $user,
    'lastupdate' => portafoliomauri_get_user_contribution_status($portafoliomauri->id, $user->id),
    'gradesetting' => $portafoliomauri->grade,
    'dategraded' => $userfinalgrade ? $userfinalgrade->dategraded : null,
);

$mform = new mod_portafoliomauri_grading_form(null, $custom);
$mform->set_data($formdata);

$submissionsurl = new moodle_url('/mod/portafoliomauri/submissions.php', array('id' => $cm->id));

if ($mform->is_cancelled()) {
    redirect($submissionsurl);
} else if ($gradeinfo = $mform->get_data()) {
    $grade = (object)array(
        'userid' => $user->id,
        'usermodified' => $USER->id,
        'rawgrade' => ($gradeinfo->xgrade < 0) ? null : $gradeinfo->xgrade,
        'feedback' => $gradeinfo->feedback,
        'feedbackformat' => FORMAT_HTML,
    );

    portafoliomauri_grade_item_update($portafoliomauri, array($user->id => $grade));

    \mod_portafoliomauri\event\portfolio_graded::create_for_user($portafoliomauri, $context, $user->id)->trigger();

    redirect($submissionsurl);
}

$PAGE->set_title(format_string($portafoliomauri->name));
$PAGE->add_body_class('mod_portafoliomauri');
$PAGE->set_heading(format_string($course->fullname));
$PAGE->navbar->add(get_string('studentportafoliomauri', 'mod_portafoliomauri'), $submissionsurl);
$PAGE->navbar->add(fullname($user));

echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($portafoliomauri->name));
echo $OUTPUT->heading(get_string('portafoliomauriof', 'mod_portafoliomauri') . ' ' . fullname($user, true), 3);
$mform->display();
echo '<br />';
echo $OUTPUT->footer();
