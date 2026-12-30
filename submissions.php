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
 * Student submissions overview and quick-grading page.
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel based on book module
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/lib.php');
require_once(__DIR__ . '/locallib.php');

global $CFG, $DB, $USER, $OUTPUT, $PAGE;

require_once($CFG->libdir . '/plagiarismlib.php');
require_once($CFG->libdir . '/gradelib.php');
require_once(__DIR__ . '/search_form.php');

$id = optional_param('id', 0, PARAM_INT); // Course module ID.
$p = optional_param('p', 0, PARAM_INT); // Portafoliomauri ID.
$currenttab = optional_param('tab', 'all', PARAM_ALPHA);
$username = optional_param('username', '', PARAM_TEXT);

$url = new moodle_url('/mod/portafoliomauri/submissions.php');
if ($id) {
    $cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $portafoliomauri->course), '*', MUST_EXIST);
    $url->param('id', $cm->id);
} else {
    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $p), '*', MUST_EXIST);
    $course = $DB->get_record('course', array('id' => $portafoliomauri->course), '*', MUST_EXIST);
    $cm = get_coursemodule_from_instance('portafoliomauri', $portafoliomauri->id, $course->id, false, MUST_EXIST);
    $url->param('p', $p);
}

if ($currenttab !== 'all') {
    $url->param('tab', $currenttab);
}
if ($username !== '') {
    $url->param('username', $username);
}
$PAGE->set_url($url);
require_login($course->id, false, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:gradeportafoliomauris', $context);
require_capability('mod/portafoliomauri:viewportafoliomauris', $context);

$PAGE->set_title(format_string($portafoliomauri->name));
$PAGE->set_heading(format_string($course->fullname));
echo $OUTPUT->header();
echo $OUTPUT->heading(format_string($portafoliomauri->name));

// Set up the list of tabs.
$allurl = new moodle_url($PAGE->url);
$allurl->remove_params('tab');
$sincelastloginurl = new moodle_url($PAGE->url, array('tab' => 'sincelastlogin'));
$nocommentsurl = new moodle_url($PAGE->url, array('tab' => 'nocomments'));
$tabs = array(
    new tabobject('all', $allurl, get_string('allusers', 'mod_portafoliomauri')),
    new tabobject('sincelastlogin', $sincelastloginurl, get_string('sincelastlogin', 'mod_portafoliomauri')),
    new tabobject('nocomments', $nocommentsurl, get_string('nocomments', 'mod_portafoliomauri')),
);

$groupmode = groups_get_activity_groupmode($cm);
$currentgroup = groups_get_activity_group($cm, true);

echo get_string('studentportafoliomauris', 'mod_portafoliomauri');
echo '<br />';
echo portafoliomauri_render_institutional_account_banner($cm->id, (int)$currentgroup, true);
echo $OUTPUT->tabtree($tabs, $currenttab);
echo get_string('filterlist', 'mod_portafoliomauri');

$tabindex = 1;
groups_print_activity_menu($cm, new moodle_url('/mod/portafoliomauri/submissions.php', array('id' => $cm->id)));

$perpage = (int)get_user_preferences('portafoliomauri_perpage', 10);
$quickgrade = (int)get_user_preferences('portafoliomauri_quickgrade', 0);
$filter = (int)get_user_preferences('portafoliomauri_filter', 0);

$optionsform = new portafoliomauri_options_form(null, array(
    'id' => $cm->id,
    'tab' => $currenttab,
    'perpage' => $perpage,
    'quickgrade' => $quickgrade,
));
if ($prefdata = $optionsform->get_data()) {
    $perpage = ($prefdata->perpage <= 0) ? 10 : (int)$prefdata->perpage;
    $quickgrade = !empty($prefdata->quickgrade) ? 1 : 0;
    set_user_preference('portafoliomauri_perpage', $perpage);
    set_user_preference('portafoliomauri_quickgrade', $quickgrade);
    $optionsform->set_data(array('perpage' => $perpage, 'quickgrade' => $quickgrade));
}

$page = optional_param('page', 0, PARAM_INT);
$fastg = optional_param('fastg', '', PARAM_RAW);
if (!empty($fastg)) {
    require_sesskey();
    $menu = optional_param_array('menu', array(), PARAM_RAW);
    $submissionfeedback = optional_param_array('submissionfeedback', array(), PARAM_RAW);
    portafoliomauri_quick_update_grades_and_feedback($cm->id, $menu, $submissionfeedback, $currentgroup, $portafoliomauri->id);
    echo $OUTPUT->notification(get_string('changessaved'), 'notifysuccess');
}

$searchform = new portafoliomauri_search_form(null, array('id' => $cm->id, 'tab' => $currenttab));
if ($username !== '') {
    $searchform->set_data(array('username' => $username));
}
$searchform->display();

if ($quickgrade) {
    $formattrs = array(
        'action' => new moodle_url('/mod/portafoliomauri/submissions.php'),
        'id' => 'fastg',
        'method' => 'post',
    );

    echo html_writer::start_tag('form', $formattrs);
    echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'id', 'value' => $cm->id));
    echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'tab', 'value' => $currenttab));
    echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'page', 'value' => $page));
    echo html_writer::empty_tag('input', array('type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()));
}

$allusers = get_users_by_capability(
    $context,
    'mod/portafoliomauri:submitportfolio',
    'u.id, u.firstname, u.lastname, u.idnumber',
    'u.firstname ASC',
    '',
    '',
    $currentgroup,
    '',
    false,
    true
);
$allusers = array_filter($allusers, function($u) use ($cm, $course, $context) {
    return portafoliomauri_can_access_user($cm, $course, $context, (int)$u->id);
});

$extrafields = \core_user\fields::get_identity_fields($context);
$tablecolumns = array_merge(
    array('picture', 'fullname'),
    $extrafields,
    array('lastupdate', 'viewportafoliomauri', 'grade', 'feedback')
);

$extrafieldnames = array();
foreach ($extrafields as $field) {
    $extrafieldnames[] = \core_user\fields::get_display_name($field);
}
$tableheaders = array_merge(
    array('', get_string('fullnameuser')),
    $extrafieldnames,
    array(
        get_string('lastupdated', 'mod_portafoliomauri'),
        get_string('viewportafoliomauri', 'mod_portafoliomauri'),
        get_string('grade', 'grades'),
        get_string('feedback'),
    )
);

require_once($CFG->libdir . '/tablelib.php');
$table = new flexible_table('mod-portafoliomauri-submissions');

$table->define_columns($tablecolumns);
$table->define_headers($tableheaders);
$table->define_baseurl($PAGE->url);

$table->sortable(true, 'lastname');
$table->collapsible(true);
$table->initialbars(true);

$table->column_suppress('picture');
$table->column_suppress('fullname');

$table->column_class('picture', 'picture');
$table->column_class('fullname', 'fullname');
foreach ($extrafields as $field) {
    $table->column_class($field, $field);
}

$table->column_class('lastupdate', 'lastupdate');
$table->column_class('viewportafoliomauri', 'viewportafoliomauri');
$table->column_class('grade', 'grade');
$table->column_class('feedback', 'feedback');

$table->set_attribute('cellspacing', '0');
$table->set_attribute('id', 'attempts');
$table->set_attribute('class', 'submissions generaltable');
$table->set_attribute('width', '100%');

$table->no_sorting('lastupdate');
$table->no_sorting('feedback');
$table->no_sorting('grade');
$table->no_sorting('viewportafoliomauri');

$table->setup();

$extratables = '';
list($where, $params) = $table->get_sql_where();
if ($where) {
    $where .= ' AND ';
}

if ($username !== '') {
    $like1 = $DB->sql_like('u.lastname', ':searchlastname', false);
    $like2 = $DB->sql_like('u.firstname', ':searchfirstname', false);
    $where .= " ($like1 OR $like2) AND ";
    $params['searchlastname'] = '%' . $DB->sql_like_escape($username) . '%';
    $params['searchfirstname'] = '%' . $DB->sql_like_escape($username) . '%';
}

if ($currenttab == 'sincelastlogin') {
    $extratables = 'JOIN {portafoliomauri_contribs} c ON c.portafoliomauriid = :portfolioid
                                                       AND c.timemodified > :lastlogin
                                                       AND c.userid = u.id';
    $params['portfolioid'] = $portafoliomauri->id;
    $params['lastlogin'] = $USER->lastlogin;
} else if ($currenttab == 'nocomments') {
    $extratables = 'JOIN {portafoliomauri_contribs} c ON c.portafoliomauriid = :portfolioid AND c.userid = u.id
                    LEFT JOIN {grade_grades} g ON g.itemid = :gradeid AND g.userid = u.id';
    $params['gradeid'] = (int)$DB->get_field('grade_items', 'id', array(
        'itemtype' => 'mod',
        'itemmodule' => 'portafoliomauri',
        'iteminstance' => $portafoliomauri->id,
    ));
    $params['portfolioid'] = $portafoliomauri->id;
    $where .= "(g.feedback IS NULL OR g.feedback = '') AND ";
}

$sort = '';
if ($sqlsort = $table->get_sql_sort()) {
    $sort = ' ORDER BY ' . $sqlsort;
}

$userfields = \core_user\fields::for_userpic()->including(...$extrafields)->get_sql('u', false, '', '', false)->selects;

if (!empty($allusers)) {
    list($insql, $inparams) = $DB->get_in_or_equal(array_keys($allusers), SQL_PARAMS_NAMED, 'uid');
    $params = array_merge($params, $inparams);

    $fromwhere = 'FROM {user} u ' . $extratables . ' WHERE ' . $where . 'u.id ' . $insql;
    $totalcount = $DB->count_records_sql("SELECT COUNT(DISTINCT u.id) $fromwhere", $params);

    $table->pagesize($perpage, $totalcount);

    $select = "SELECT DISTINCT $userfields ";
    $pusers = $DB->get_records_sql($select . $fromwhere . $sort, $params, $table->get_page_start(), $table->get_page_size());

    $grademenu = make_grades_menu($portafoliomauri->grade);

    $strview = get_string('view');
    $strnotstarted = get_string('notstarted', 'mod_portafoliomauri');
    $strprivate = get_string('private', 'mod_portafoliomauri');
    $strgrade = get_string('grade', 'grades');

    foreach ($pusers as $puser) {
        $picture = $OUTPUT->user_picture($puser);
        $usercontribution = portafoliomauri_get_user_contribution_status($portafoliomauri->id, $puser->id);
        $private = false;
        if (!$usercontribution) {
            $private = $DB->record_exists('portafoliomauri_contribs', array(
                'portafoliomauriid' => $portafoliomauri->id,
                'userid' => $puser->id,
            ));
        }

        $userfinalgrade = new stdClass();
        $userfinalgrade->grade = null;
        $userfinalgrade->str_grade = '-';
        $feedback = '-';

        if ($usercontribution) {
            $lastupdated = userdate($usercontribution);
            $usergrade = grade_get_grades($course->id, 'mod', 'portafoliomauri', $portafoliomauri->id, $puser->id);
            if (!empty($usergrade->items) && isset($usergrade->items[0]->grades[$puser->id])) {
                $userfinalgrade = $usergrade->items[0]->grades[$puser->id];

                if ($quickgrade && empty($userfinalgrade->locked)) {
                    $attributes = array('tabindex' => $tabindex++);
                    $selectedgrade = is_null($userfinalgrade->grade) ? -1 : (int)round((float)$userfinalgrade->grade, 0);
                    $menu = html_writer::select(
                        $grademenu,
                        'menu[' . $puser->id . ']',
                        $selectedgrade,
                        array(-1 => get_string('nograde')),
                        $attributes
                    );
                    $userfinalgrade->str_grade = '<div id="g' . $puser->id . '">' . $menu . '</div>';
                }

                if (!empty($userfinalgrade->feedback) && !$quickgrade) {
                    $feedback = format_text($userfinalgrade->feedback, FORMAT_HTML);
                } else if ($quickgrade) {
                    $feedback = '<div id="feedback' . $puser->id . '">' .
                        '<textarea tabindex="' . $tabindex++ . '" name="submissionfeedback[' . $puser->id . ']" id="submissionfeedback' .
                        $puser->id . '" rows="2" cols="20">' . s((string)$userfinalgrade->feedback) . '</textarea></div>';
                }
            }
        } else {
            $lastupdated = '-';
        }

        if ($usercontribution) {
            $linkparams = array('id' => $cm->id, 'userid' => $puser->id);
            $viewurl = new moodle_url('/mod/portafoliomauri/viewcontribute.php', $linkparams);
            $gradeurl = new moodle_url('/mod/portafoliomauri/updategrade.php', $linkparams);
            $zipurl = new moodle_url('/mod/portafoliomauri/tool/export/zipportafoliomauri.php', $linkparams);
            $pdfurl = new moodle_url('/mod/portafoliomauri/tool/print/pdfportafoliomauri.php', $linkparams + array('sesskey' => sesskey()));
            $statuspublish = html_writer::link($viewurl, $strview) . ' | ' .
                html_writer::link($gradeurl, $strgrade) . ' | ' .
                html_writer::link($zipurl, get_string('exportzipshort', 'mod_portafoliomauri')) . ' | ' .
                html_writer::link($pdfurl, get_string('exportpdfshort', 'mod_portafoliomauri'));
            $portfoliobtn = portafoliomauri_get_portfolio_export_button($cm->id, (int)$puser->id);
            if ($portfoliobtn !== '') {
                $statuspublish .= ' | ' . $portfoliobtn;
            }
            $rowclass = '';
        } else if ($private) {
            $statuspublish = $strprivate;
            $rowclass = 'late';
        } else {
            $statuspublish = $strnotstarted;
            $rowclass = 'late';
        }

        $userlink = html_writer::link(
            new moodle_url('/user/view.php', array('id' => $puser->id, 'course' => $course->id)),
            fullname($puser, has_capability('moodle/site:viewfullnames', $context))
        );
        $extradata = array();
        foreach ($extrafields as $field) {
            $extradata[] = s((string)($puser->{$field} ?? ''));
        }
        $row = array_merge(
            array($picture, $userlink),
            $extradata,
            array($lastupdated, $statuspublish, $userfinalgrade->str_grade, $feedback)
        );
        $table->add_data($row, $rowclass);
    }
    $table->finish_output();
} else {
    echo html_writer::tag('div', get_string('nosubmisson', 'mod_portafoliomauri'), array('class' => 'nosubmisson'));
}

if ($quickgrade && !empty($allusers)) {
    $savefeedback = html_writer::empty_tag('input', array(
        'type' => 'submit',
        'name' => 'fastg',
        'class' => 'btn btn-primary mt-2',
        'value' => get_string('saveallfeedback', 'mod_portafoliomauri'),
    ));
    echo html_writer::tag('div', $savefeedback, array('class' => 'fastgbutton'));
    echo html_writer::end_tag('form');
} else if ($quickgrade) {
    echo html_writer::end_tag('form');
}

$optionsform->display();

echo $OUTPUT->footer();
