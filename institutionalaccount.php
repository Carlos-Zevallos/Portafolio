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
 * Teacher institutional account configuration & Moodle 5.3 Portfolios status page.
 *
 * @package    mod_portafoliomauri
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');
require_once(__DIR__ . '/locallib.php');
require_once(__DIR__ . '/institutionalaccount_form.php');

use mod_portafoliomauri\institutional_account;

global $DB, $OUTPUT, $PAGE, $USER;

$id = required_param('id', PARAM_INT); // Course Module ID.
$accountid = optional_param('accountid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

$cm = get_coursemodule_from_id('portafoliomauri', $id, 0, false, MUST_EXIST);
$course = $DB->get_record('course', array('id' => $cm->course), '*', MUST_EXIST);
$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance), '*', MUST_EXIST);

require_login($course, false, $cm);

$context = context_module::instance($cm->id);
require_capability('mod/portafoliomauri:viewportafoliomauris', $context);

$pageurl = new moodle_url('/mod/portafoliomauri/institutionalaccount.php', array('id' => $cm->id));
$submissionsurl = new moodle_url('/mod/portafoliomauri/submissions.php', array('id' => $cm->id));
$PAGE->set_url($pageurl);
$PAGE->set_title(format_string($portafoliomauri->name) . ': ' . get_string('institutionalaccount', 'mod_portafoliomauri'));
$PAGE->set_heading(format_string($course->fullname));
$PAGE->add_body_class('mod_portafoliomauri');
$PAGE->navbar->add(get_string('studentportafoliomauri', 'mod_portafoliomauri'), $submissionsurl);
$PAGE->navbar->add(get_string('institutionalaccount', 'mod_portafoliomauri'));

if ($action === 'setdefault' && $accountid) {
    require_sesskey();
    institutional_account::set_default($USER->id, $accountid);
    redirect($pageurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
} else if ($action === 'delete' && $accountid) {
    require_sesskey();
    institutional_account::delete_account($USER->id, $accountid);
    redirect($pageurl, get_string('institutionalaccountdeleted', 'mod_portafoliomauri'), null, \core\output\notification::NOTIFY_SUCCESS);
}

$mform = new mod_portafoliomauri_institutional_account_form(null, array('cmid' => $cm->id));
if ($accountid && $action !== 'delete') {
    $existing = $DB->get_record('portafoliomauri_accounts', array('id' => $accountid, 'userid' => $USER->id), '*', MUST_EXIST);
    $existing->accountid = $existing->id;
    $existing->id = $cm->id;
    $mform->set_data($existing);
} else {
    $defaults = institutional_account::get_user_system_defaults((int)$USER->id);
    $detectedprovider = institutional_account::detect_cloud_provider($defaults['accountemail']);
    $mform->set_data(array(
        'id' => $cm->id,
        'accountemail' => $defaults['accountemail'],
        'accountname' => $defaults['accountname'],
        'institution' => $defaults['institution'],
        'provider' => ($detectedprovider === 'onedrive' || $detectedprovider === 'googledrive') ? $detectedprovider : 'institutional',
    ));
}

if ($mform->is_cancelled()) {
    redirect($submissionsurl);
} else if ($data = $mform->get_data()) {
    $savedata = (object)array(
        'id' => !empty($data->accountid) ? (int)$data->accountid : 0,
        'accountemail' => $data->accountemail,
        'accountname' => $data->accountname,
        'provider' => $data->provider,
        'institution' => $data->institution,
        'isdefault' => !empty($data->isdefault) ? 1 : 0,
    );
    institutional_account::save_account($USER->id, $savedata);
    redirect($pageurl, get_string('institutionalaccountsaved', 'mod_portafoliomauri'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('institutionalaccount', 'mod_portafoliomauri'));

echo $OUTPUT->notification(get_string('institutionalaccountintro', 'mod_portafoliomauri'), 'info');

$alloweddomains = trim((string)get_config('portafoliomauri', 'institutionaldomains'));
if ($alloweddomains !== '') {
    echo html_writer::tag(
        'p',
        html_writer::tag('strong', get_string('allowedinstitutionaldomains', 'mod_portafoliomauri') . ': ') . s($alloweddomains),
        array('class' => 'text-muted')
    );
}

// List configured institutional accounts.
$accounts = institutional_account::get_accounts($USER->id);
$providers = institutional_account::get_providers();
if ($accounts) {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable mb-4';
    $table->head = array(
        get_string('institutionalemail', 'mod_portafoliomauri'),
        get_string('institutionalaccountname', 'mod_portafoliomauri'),
        get_string('institutionname', 'mod_portafoliomauri'),
        get_string('institutionalprovider', 'mod_portafoliomauri'),
        get_string('status'),
        get_string('actions'),
    );

    foreach ($accounts as $acc) {
        $statusbadge = !empty($acc->isdefault)
            ? html_writer::span(get_string('defaultaccount', 'mod_portafoliomauri'), 'badge bg-success text-white')
            : html_writer::span(get_string('secondaryaccount', 'mod_portafoliomauri'), 'badge bg-secondary text-white');

        $actions = array();
        if (empty($acc->isdefault)) {
            $defurl = new moodle_url($pageurl, array('action' => 'setdefault', 'accountid' => $acc->id, 'sesskey' => sesskey()));
            $actions[] = html_writer::link($defurl, get_string('makedefault', 'mod_portafoliomauri'));
        }
        $editurl = new moodle_url($pageurl, array('accountid' => $acc->id));
        $actions[] = html_writer::link($editurl, get_string('edit'));
        $delurl = new moodle_url($pageurl, array('action' => 'delete', 'accountid' => $acc->id, 'sesskey' => sesskey()));
        $actions[] = html_writer::link($delurl, get_string('delete'));

        $table->data[] = array(
            s($acc->accountemail),
            s($acc->accountname),
            s($acc->institution),
            s($providers[$acc->provider] ?? $acc->provider),
            $statusbadge,
            implode(' | ', $actions),
        );
    }
    echo html_writer::table($table);
}

// Add / edit form.
$mform->display();

// Moodle 5.3 Core Portfolios Subsystem Integration Status.
echo $OUTPUT->heading(get_string('moodleportfoliosintegration', 'mod_portafoliomauri'), 3, 'mt-4');
$portfoliostatus = institutional_account::get_moodle_portfolios_status($USER->id);
if ($portfoliostatus['enabled']) {
    echo html_writer::tag('p', get_string('moodleportfoliosenabled_desc', 'mod_portafoliomauri'));
    if (!empty($portfoliostatus['instances'])) {
        $plist = new html_table();
        $plist->attributes['class'] = 'generaltable mb-3';
        $plist->head = array(
            get_string('name'),
            get_string('plugin'),
            get_string('status'),
        );
        foreach ($portfoliostatus['instances'] as $pinst) {
            $vis = $pinst['visibletouser']
                ? html_writer::span(get_string('active'), 'badge bg-success text-white')
                : html_writer::span(get_string('hidden'), 'badge bg-warning text-dark');
            $plist->data[] = array(s($pinst['name']), s($pinst['plugin']), $vis);
        }
        echo html_writer::table($plist);
    } else {
        echo $OUTPUT->notification(get_string('nomoodleportfoliosactive', 'mod_portafoliomauri'), 'warning');
    }

    echo html_writer::start_div('d-flex gap-2 flex-wrap mb-3');
    echo $OUTPUT->single_button(
        new moodle_url('/user/portfolio.php'),
        get_string('configuremoodleportfolios', 'mod_portafoliomauri'),
        'get'
    );
    echo $OUTPUT->single_button(
        new moodle_url('/user/portfoliologs.php'),
        get_string('viewportfoliologs', 'mod_portafoliomauri'),
        'get'
    );
    echo html_writer::end_div();
} else {
    echo $OUTPUT->notification(get_string('moodleportfoliosdisabled_desc', 'mod_portafoliomauri'), 'warning');
}

echo $OUTPUT->single_button($submissionsurl, get_string('backtosubmissions', 'mod_portafoliomauri'), 'get');
echo $OUTPUT->footer();
