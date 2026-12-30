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
 * portafoliomauri module core interaction API
 *
 * @package    mod_portafoliomauri
 * @copyright  2004-2011 Petr Skoda  {@link http://skodak.org}
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Returns list of available numbering types
 * @return array
 */
function portafoliomauri_get_numbering_types(): array {
    require_once(__DIR__ . '/locallib.php');

    return array(
        PORTAFOLIOMAURI_NUM_NONE => get_string('numbering0', 'mod_portafoliomauri'),
        PORTAFOLIOMAURI_NUM_NUMBERS => get_string('numbering1', 'mod_portafoliomauri'),
        PORTAFOLIOMAURI_NUM_BULLETS => get_string('numbering2', 'mod_portafoliomauri'),
        PORTAFOLIOMAURI_NUM_INDENTED => get_string('numbering3', 'mod_portafoliomauri'),
    );
}

/**
 * Returns all other caps used in module
 * @return array
 */
function portafoliomauri_get_extra_capabilities(): array {
    // Used for group-members-only.
    return array('moodle/site:accessallgroups');
}

/**
 * Normalizes checkbox and completion fields before saving a portafoliomauri instance.
 *
 * @param stdClass $data
 * @return stdClass
 */
function portafoliomauri_normalize_instance_data(stdClass $data): stdClass {
    $checkboxes = array(
        'customtitles',
        'printing',
        'publishnotification',
        'collapsesubchapters',
        'peersharing',
        'timeofday',
        'displayoutline',
        'participantadd',
        'notifyaddentry',
        'automaticgrading',
        'skipintro',
        'myactivitylink',
        'klassenbuchtrainer',
    );
    foreach ($checkboxes as $field) {
        if (!isset($data->$field)) {
            $data->$field = 0;
        }
    }

    if (empty($data->completioncontributionsenabled) || empty($data->completioncontributions)) {
        $data->completioncontributions = 0;
    } else {
        $data->completioncontributions = max(0, (int)$data->completioncontributions);
    }

    return $data;
}

/**
 * Add portafoliomauri instance.
 *
 * @param stdClass $portafoliomauri
 * @param object|null $mform
 * @return int new portafoliomauri instance id
 */
function portafoliomauri_add_instance(stdClass $portafoliomauri, $mform = null): int {
    global $DB;

    $portafoliomauri = portafoliomauri_normalize_instance_data($portafoliomauri);
    $portafoliomauri->timecreated = time();
    $portafoliomauri->timemodified = $portafoliomauri->timecreated;

    $portafoliomauri->id = $DB->insert_record('portafoliomauri', $portafoliomauri);

    if ($portafoliomauri->id) {
        $addcontent = get_string('addcontent', 'mod_portafoliomauri');
        $chapternumber = max(0, (int)($portafoliomauri->chapternumber ?? 0));

        for ($ch = 0; $ch < $chapternumber; $ch++) {
            $initchapter = new stdClass();
            $initchapter->portafoliomauriid = $portafoliomauri->id;
            $initchapter->pagenum = $ch + 1;
            $initchapter->subchapter = 0;
            $initchapter->title = get_string('chapter', 'mod_portafoliomauri', ($ch + 1));
            $initchapter->content = "<p>{$addcontent}</p><hr /><p></p>";
            $initchapter->contentformat = FORMAT_HTML;
            $initchapter->hidden = 0;
            $initchapter->timecreated = $portafoliomauri->timecreated;
            $initchapter->timemodified = $portafoliomauri->timecreated;
            $initchapter->importsrc = '';
            $initchapter->userid = 0;
            $DB->insert_record('portafoliomauri_chapters', $initchapter);
        }
    }

    portafoliomauri_grade_item_update($portafoliomauri);

    $completiontimeexpected = !empty($portafoliomauri->completionexpected) ? $portafoliomauri->completionexpected : null;
    if (!empty($portafoliomauri->coursemodule)) {
        \core_completion\api::update_completion_date_event(
            $portafoliomauri->coursemodule,
            'portafoliomauri',
            $portafoliomauri->id,
            $completiontimeexpected
        );
    }

    return $portafoliomauri->id;
}

/**
 * Update portafoliomauri instance.
 *
 * @param stdClass $data
 * @param object|null $mform
 * @return bool true
 */
function portafoliomauri_update_instance(stdClass $data, $mform = null): bool {
    global $DB;

    $data = portafoliomauri_normalize_instance_data($data);
    $data->timemodified = time();

    $existing = $DB->get_record('portafoliomauri', array('id' => $data->instance), 'id, chapternumber, revision', MUST_EXIST);
    $regrade = !empty($data->automaticgrading) && ((int)$data->chapternumber !== (int)$existing->chapternumber);

    $data->id = $data->instance;
    $data->revision = $existing->revision + 1;

    $DB->update_record('portafoliomauri', $data);

    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $data->id), '*', MUST_EXIST);
    if (!empty($data->coursemodule)) {
        $portafoliomauri->cmidnumber = $data->cmidnumber ?? '';
    }
    portafoliomauri_grade_item_update($portafoliomauri);

    if ($regrade) {
        portafoliomauri_regrade($portafoliomauri);
    }

    $completiontimeexpected = !empty($data->completionexpected) ? $data->completionexpected : null;
    if (!empty($data->coursemodule)) {
        \core_completion\api::update_completion_date_event(
            $data->coursemodule,
            'portafoliomauri',
            $portafoliomauri->id,
            $completiontimeexpected
        );
    }

    return true;
}

/**
 * Given an ID of an instance of this module,
 * this function will permanently delete the instance
 * and any data that depends on it.
 *
 * @param int $id
 * @return bool success
 */
function portafoliomauri_delete_instance($id): bool {
    global $DB;

    if (!$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $id))) {
        return false;
    }

    // Delete stored files if course module context exists.
    if ($cm = get_coursemodule_from_instance('portafoliomauri', $portafoliomauri->id, $portafoliomauri->course)) {
        $context = context_module::instance($cm->id);
        $fs = get_file_storage();
        $fs->delete_area_files($context->id, 'mod_portafoliomauri');
        \core_completion\api::update_completion_date_event($cm->id, 'portafoliomauri', $portafoliomauri->id, null);
    }

    // Delete grade item.
    portafoliomauri_grade_item_delete($portafoliomauri);

    $DB->delete_records('portafoliomauri_status', array('portafoliomauriid' => $portafoliomauri->id));
    $DB->delete_records('portafoliomauri_contribs', array('portafoliomauriid' => $portafoliomauri->id));
    $DB->delete_records('portafoliomauri_chapters', array('portafoliomauriid' => $portafoliomauri->id));
    $DB->delete_records('portafoliomauri', array('id' => $portafoliomauri->id));

    if (!empty($portafoliomauri->klassenbuchtrainer) && portafoliomauri_include_klassenbuchtrainer()) {
        klassenbuchtool_lernschritte_delete_instance($portafoliomauri, 'portafoliomauri');
    }

    return true;
}

/**
 * Includes Klassenbuch trainer integration library if installed.
 *
 * @return bool
 */
function portafoliomauri_include_klassenbuchtrainer(): bool {
    global $CFG;
    $path = $CFG->dirroot . '/mod/klassenbuch/tool/lernschritte/lib.php';
    if (!file_exists($path)) {
        return false;
    }
    require_once($path);
    return true;
}

/**
 * Return user outline for activity reports.
 *
 * @param stdClass $course
 * @param stdClass $user
 * @param cm_info|stdClass $mod
 * @param stdClass $portafoliomauri
 * @return stdClass|null
 */
function portafoliomauri_user_outline($course, $user, $mod, $portafoliomauri): ?stdClass {
    global $DB;

    $sql = "SELECT COUNT(id) AS total, MAX(timemodified) AS lastmodified
              FROM {portafoliomauri_contribs}
             WHERE portafoliomauriid = :portafoliomauriid AND userid = :userid";
    $record = $DB->get_record_sql($sql, array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $user->id));

    if ($record && !empty($record->total)) {
        $result = new stdClass();
        $result->info = get_string('contributions', 'mod_portafoliomauri') . ': ' . (int)$record->total;
        $result->time = (int)$record->lastmodified;
        return $result;
    }

    return null;
}

/**
 * Print a detailed representation of what a user has done with
 * a given particular instance of this module, for user activity reports.
 *
 * @param stdClass $course
 * @param stdClass $user
 * @param cm_info|stdClass $mod
 * @param stdClass $portafoliomauri
 * @return bool
 */
function portafoliomauri_user_complete($course, $user, $mod, $portafoliomauri): bool {
    global $DB;

    $count = $DB->count_records('portafoliomauri_contribs', array(
        'portafoliomauriid' => $portafoliomauri->id,
        'userid' => $user->id,
    ));

    echo get_string('contributions', 'mod_portafoliomauri') . ': ' . $count;
    return true;
}

/**
 * Given a course and a time, this module should find recent activity
 * that has occurred in portafoliomauri activities and print it out.
 *
 * @param stdClass $course
 * @param bool $isteacher
 * @param int $timestart
 * @return bool
 */
function portafoliomauri_print_recent_activity($course, $isteacher, $timestart): bool {
    return false;
}

/**
 * Recompute automatic grades for all contributors of an instance.
 *
 * @param stdClass $instance
 * @return void
 */
function portafoliomauri_regrade(stdClass $instance): void {
    global $DB;
    $contributors = $DB->get_fieldset_sql(
        'SELECT DISTINCT userid FROM {portafoliomauri_contribs} WHERE portafoliomauriid = ?',
        array($instance->id)
    );
    foreach ($contributors as $userid) {
        portafoliomauri_automatic_grading($instance, (int)$userid);
    }
}

/**
 * No module-level grades array helper needed; grades are updated directly via grade_update().
 *
 * @param int $portafoliomauriid
 * @return null
 */
function portafoliomauri_grades($portafoliomauriid) {
    return null;
}

/**
 * Get user grades for gradebook updates.
 *
 * @param stdClass $portafoliomauri
 * @param int $userid specific user only, 0 means all
 * @return false
 */
function portafoliomauri_get_user_grades($portafoliomauri, $userid = 0) {
    return false;
}

/**
 * Update activity grades.
 *
 * @param stdClass $portafoliomauri
 * @param int $userid specific user only, 0 means all
 * @param bool $nullifnone
 * @return void
 */
function portafoliomauri_update_grades($portafoliomauri, $userid = 0, $nullifnone = true): void {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    if ($portafoliomauri->grade == 0) {
        portafoliomauri_grade_item_update($portafoliomauri);
    } else if ($grades = portafoliomauri_get_user_grades($portafoliomauri, $userid)) {
        foreach ($grades as $k => $v) {
            if ($v->rawgrade == -1) {
                $grades[$k]->rawgrade = null;
            }
        }
        portafoliomauri_grade_item_update($portafoliomauri, $grades);
    } else {
        portafoliomauri_grade_item_update($portafoliomauri);
    }
}

/**
 * Update all grades in gradebook.
 *
 * @return void
 */
function portafoliomauri_upgrade_grades(): void {
    global $DB;

    $sql = "SELECT COUNT('x')
              FROM {portafoliomauri} a, {course_modules} cm, {modules} m
             WHERE m.name='portafoliomauri' AND m.id=cm.module AND cm.instance=a.id";
    $count = $DB->count_records_sql($sql);

    $sql = "SELECT a.*, cm.idnumber AS cmidnumber, a.course AS courseid
              FROM {portafoliomauri} a, {course_modules} cm, {modules} m
             WHERE m.name='portafoliomauri' AND m.id=cm.module AND cm.instance=a.id";
    $rs = $DB->get_recordset_sql($sql);
    if ($rs->valid()) {
        $pbar = new progress_bar('portafoliomauriupgradegrades', 500, true);
        $i = 0;
        foreach ($rs as $portafoliomauri) {
            $i++;
            upgrade_set_timeout(60 * 5);
            portafoliomauri_update_grades($portafoliomauri);
            $pbar->update($i, $count, "Updating portafoliomauri grades ($i/$count).");
        }
        upgrade_set_timeout();
    }
    $rs->close();
}

/**
 * Create or update grade item for given portafoliomauri.
 *
 * @param stdClass $portafoliomauri object with optional cmidnumber
 * @param mixed $grades optional array/object of grade(s); 'reset' means reset grades in gradebook
 * @return int 0 if ok, error code otherwise
 */
function portafoliomauri_grade_item_update(stdClass $portafoliomauri, $grades = null): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    if (property_exists($portafoliomauri, 'cmidnumber')) {
        $params = array('itemname' => $portafoliomauri->name, 'idnumber' => $portafoliomauri->cmidnumber);
    } else {
        $params = array('itemname' => $portafoliomauri->name);
    }

    if (!isset($portafoliomauri->courseid)) {
        $portafoliomauri->courseid = $portafoliomauri->course;
    }

    if ($portafoliomauri->grade > 0) {
        $params['gradetype'] = GRADE_TYPE_VALUE;
        $params['grademax'] = $portafoliomauri->grade;
        $params['grademin'] = 0;
    } else if ($portafoliomauri->grade < 0) {
        $params['gradetype'] = GRADE_TYPE_SCALE;
        $params['scaleid'] = -$portafoliomauri->grade;
    } else {
        $params['gradetype'] = GRADE_TYPE_TEXT;
    }

    if ($grades === 'reset') {
        $params['reset'] = true;
        $grades = null;
    }

    return grade_update('mod/portafoliomauri', $portafoliomauri->courseid, 'mod', 'portafoliomauri', $portafoliomauri->id, 0, $grades, $params);
}

/**
 * Delete grade item for given portafoliomauri.
 *
 * @param stdClass $portafoliomauri
 * @return int
 */
function portafoliomauri_grade_item_delete(stdClass $portafoliomauri): int {
    global $CFG;
    require_once($CFG->libdir . '/gradelib.php');

    $courseid = $portafoliomauri->courseid ?? $portafoliomauri->course;
    return grade_update(
        'mod/portafoliomauri',
        $courseid,
        'mod',
        'portafoliomauri',
        $portafoliomauri->id,
        0,
        null,
        array('deleted' => 1)
    );
}

/**
 * Checks if scale is being used by any instance of portafoliomauri.
 *
 * @param int $portafoliomauriid
 * @param int $scaleid
 * @return bool
 */
function portafoliomauri_scale_used($portafoliomauriid, $scaleid): bool {
    global $DB;

    if ($scaleid && $DB->record_exists('portafoliomauri', array('id' => $portafoliomauriid, 'grade' => -$scaleid))) {
        return true;
    }
    return false;
}

/**
 * Checks if scale is being used by any instance of portafoliomauri.
 *
 * @param int $scaleid
 * @return bool
 */
function portafoliomauri_scale_used_anywhere($scaleid): bool {
    global $DB;

    if ($scaleid && $DB->record_exists('portafoliomauri', array('grade' => -$scaleid))) {
        return true;
    }
    return false;
}

/**
 * Return read actions.
 * @return array
 */
function portafoliomauri_get_view_actions(): array {
    $return = array('view', 'view all');

    $plugins = get_plugin_list('portafoliomauritool');
    foreach ($plugins as $plugin => $dir) {
        if (file_exists("$dir/lib.php")) {
            require_once("$dir/lib.php");
        }
        $function = 'portafoliomauritool_' . $plugin . '_get_view_actions';
        if (function_exists($function)) {
            if ($actions = $function()) {
                $return = array_merge($return, $actions);
            }
        }
    }

    return $return;
}

/**
 * Return write actions.
 * @return array
 */
function portafoliomauri_get_post_actions(): array {
    $return = array('update');

    $plugins = get_plugin_list('portafoliomauritool');
    foreach ($plugins as $plugin => $dir) {
        if (file_exists("$dir/lib.php")) {
            require_once("$dir/lib.php");
        }
        $function = 'portafoliomauritool_' . $plugin . '_get_post_actions';
        if (function_exists($function)) {
            if ($actions = $function()) {
                $return = array_merge($return, $actions);
            }
        }
    }

    return $return;
}

/**
 * Supported features.
 *
 * @param string $feature FEATURE_xx constant for requested feature
 * @return mixed True if module supports feature, false if not, null if doesn't know
 */
function portafoliomauri_supports(string $feature) {
    switch ($feature) {
        case FEATURE_GROUPS:
            return true;
        case FEATURE_GROUPINGS:
            return true;
        case FEATURE_MOD_INTRO:
            return true;
        case FEATURE_SHOW_DESCRIPTION:
            return true;
        case FEATURE_COMPLETION_TRACKS_VIEWS:
            return true;
        case FEATURE_COMPLETION_HAS_RULES:
            return true;
        case FEATURE_GRADE_HAS_GRADE:
            return true;
        case FEATURE_GRADE_OUTCOMES:
            return true;
        case FEATURE_BACKUP_MOODLE2:
            return true;
        case FEATURE_ADVANCED_GRADING:
            return false;
        case FEATURE_MOD_PURPOSE:
            return MOD_PURPOSE_ASSESSMENT;
        default:
            return null;
    }
}

/**
 * Add information for course module display and custom completion rules.
 *
 * @param stdClass $coursemodule
 * @return cached_cm_info|null
 */
function portafoliomauri_get_coursemodule_info(stdClass $coursemodule): ?cached_cm_info {
    global $DB;

    $fields = 'id, name, intro, introformat, completioncontributions';
    if (!$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $coursemodule->instance), $fields)) {
        return null;
    }

    $result = new cached_cm_info();
    $result->name = $portafoliomauri->name;

    if ($coursemodule->showdescription) {
        $result->content = format_module_intro('portafoliomauri', $portafoliomauri, $coursemodule->id, false);
    }

    if ((int)$coursemodule->completion === COMPLETION_TRACKING_AUTOMATIC) {
        $result->customdata['customcompletionrules']['completioncontributions'] = (int)$portafoliomauri->completioncontributions;
    }

    return $result;
}

/**
 * Adds module specific settings to the settings block / secondary navigation.
 *
 * @param settings_navigation $settingsnav The settings navigation object
 * @param navigation_node $portafoliomaurinode The node to add module settings to
 * @return void
 */
function portafoliomauri_extend_settings_navigation(settings_navigation $settingsnav, navigation_node $portafoliomaurinode): void {
    global $USER, $PAGE, $DB;

    if (empty($PAGE->cm) || $PAGE->cm->modname !== 'portafoliomauri') {
        return;
    }

    $cmid = $PAGE->cm->id;
    $context = context_module::instance($cmid);
    $plugins = get_plugin_list('portafoliomauritool');
    foreach ($plugins as $plugin => $dir) {
        if (file_exists("$dir/lib.php")) {
            require_once("$dir/lib.php");
        }
        $function = 'portafoliomauritool_' . $plugin . '_extend_settings_navigation';
        if (function_exists($function)) {
            $function($settingsnav, $portafoliomaurinode);
        }
    }

    $params = $PAGE->url->params();
    $chapterid = !empty($params['chapterid']) ? (int)$params['chapterid'] : 0;

    $allowedit = has_capability('mod/portafoliomauri:edit', $context);
    $portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $PAGE->cm->instance), '*', MUST_EXIST);

    // View/Edit template or portfolio link.
    if ($allowedit) {
        $templateurl = new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array('id' => $cmid));
        $portafoliomaurinode->add(
            get_string('viewtemplate', 'mod_portafoliomauri'),
            $templateurl,
            navigation_node::TYPE_SETTING,
            null,
            'portafoliomauritemplate'
        );
    }

    // Grade console link.
    if (has_capability('mod/portafoliomauri:viewportafoliomauris', $context)) {
        $gradeconsole = get_string('studentportafoliomauri', 'mod_portafoliomauri');
        $url = new moodle_url('/mod/portafoliomauri/submissions.php', array('id' => $cmid));
        $portafoliomaurinode->add(
            $gradeconsole,
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'portafoliomaurisubmissions',
            new pix_icon('console', '', 'portafoliomauritool_print', array('class' => 'icon'))
        );

        $insturl = new moodle_url('/mod/portafoliomauri/institutionalaccount.php', array('id' => $cmid));
        $portafoliomaurinode->add(
            get_string('institutionalaccount', 'mod_portafoliomauri'),
            $insturl,
            navigation_node::TYPE_SETTING,
            null,
            'portafoliomauriinstitutionalaccount'
        );
    }

    // Export links for students who have at least one contribution.
    if (!$allowedit && portafoliomauri_get_user_contribution_status($portafoliomauri->id, $USER->id)) {
        if (empty($portafoliomauri->klassenbuchtrainer) && has_capability('portafoliomauritool/print:print', $context)) {
            $pdfurl = new moodle_url('/mod/portafoliomauri/tool/print/pdfportafoliomauri.php', array(
                'id' => $cmid,
                'sesskey' => sesskey(),
            ));
            $portafoliomaurinode->add(
                get_string('exportpdf', 'mod_portafoliomauri'),
                $pdfurl,
                navigation_node::TYPE_SETTING,
                null,
                'portafoliomauriexportpdf',
                new pix_icon('pdf', '', 'portafoliomauritool_print', array('class' => 'icon'))
            );

            $zipurl = new moodle_url('/mod/portafoliomauri/tool/export/zipportafoliomauri.php', array('id' => $cmid));
            $portafoliomaurinode->add(
                get_string('exportzip', 'mod_portafoliomauri'),
                $zipurl,
                navigation_node::TYPE_SETTING,
                null,
                'portafoliomauriexportzip',
                new pix_icon('zip', '', 'portafoliomauritool_export', array('class' => 'icon'))
            );
        }
    }

    // Turn student chapter editing on/off.
    if (!empty($chapterid) && portafoliomauri_get_collaborative_status($portafoliomauri) && !$allowedit) {
        $useredit = optional_param('useredit', 0, PARAM_BOOL);
        if (!empty($useredit)) {
            $tocedit = get_string('stopedit', 'mod_portafoliomauri');
            $edit = '0';
        } else {
            $tocedit = get_string('edityourchapters', 'mod_portafoliomauri');
            $edit = '1';
        }
        $url = new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array(
            'id' => $cmid,
            'chapterid' => $chapterid,
            'sesskey' => sesskey(),
            'useredit' => $edit,
        ));
        $portafoliomaurinode->add(
            $tocedit,
            $url,
            navigation_node::TYPE_SETTING,
            null,
            'portafoliomauriuseredit',
            new pix_icon('editstatus', '', 'portafoliomauritool_print', array('class' => 'icon'))
        );
    }

    // Turn teacher editing on/off.
    if (!empty($chapterid) && $allowedit) {
        if (!empty($USER->editing)) {
            $string = get_string('turneditingoff');
            $edit = '0';
        } else {
            $string = get_string('turneditingon');
            $edit = '1';
        }
        $url = new moodle_url('/mod/portafoliomauri/viewportafoliomauri.php', array(
            'id' => $cmid,
            'chapterid' => $chapterid,
            'edit' => $edit,
            'sesskey' => sesskey(),
        ));
        $portafoliomaurinode->add($string, $url, navigation_node::TYPE_SETTING, null, 'portafoliomaurieditmode');
    }
}

/**
 * Format and return attachments HTML or text for a contribution.
 *
 * @param stdClass $contribution
 * @param stdClass|cm_info $cm
 * @param string|null $type html, text, or null
 * @param string $align left or right
 * @return string
 */
function portafoliomauri_print_attachments(stdClass $contribution, $cm, ?string $type = null, string $align = 'right'): string {
    global $OUTPUT;

    if (!$context = context_module::instance($cm->id)) {
        return '';
    }
    $strattachment = get_string('attachment', 'portafoliomauri');

    $fs = get_file_storage();
    $output = '';
    $items = array();
    /** @var stored_file[] $files */
    if ($files = $fs->get_area_files($context->id, 'mod_portafoliomauri', 'attachment', $contribution->id, 'timemodified', false)) {
        foreach ($files as $file) {
            $filename = $file->get_filename();
            $mimetype = $file->get_mimetype();
            $path = moodle_url::make_pluginfile_url(
                $file->get_contextid(),
                $file->get_component(),
                $file->get_filearea(),
                $file->get_itemid(),
                $file->get_filepath(),
                $file->get_filename()
            );

            if ($type === 'text') {
                $output .= "$strattachment " . s($filename) . ":\n$path\n";
            } else {
                $items[] = array(
                    'url' => $path->out(false),
                    'iconurl' => $OUTPUT->image_url(file_mimetype_icon($mimetype))->out(false),
                    'mimetype' => $mimetype,
                    'filename' => $filename,
                );
            }
        }
    }

    if ($type !== 'text' && !empty($items)) {
        return $OUTPUT->render_from_template('mod_portafoliomauri/contribution_attachments', array('attachments' => $items));
    }

    return $output;
}

/**
 * Lists all browsable file areas.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @return array
 */
function portafoliomauri_get_file_areas($course, $cm, $context): array {
    return array(
        'chapter' => get_string('chapters', 'mod_portafoliomauri'),
        'contribution' => get_string('contributions', 'mod_portafoliomauri'),
        'attachment' => get_string('attachment', 'mod_portafoliomauri'),
    );
}

/**
 * File browsing support for portafoliomauri module content area.
 *
 * @param object $browser
 * @param array $areas
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param int|null $itemid
 * @param string|null $filepath
 * @param string|null $filename
 * @return file_info|null
 */
function portafoliomauri_get_file_info($browser, $areas, $course, $cm, $context, $filearea, $itemid, $filepath, $filename) {
    global $CFG, $DB;

    if (!has_capability('mod/portafoliomauri:view', $context)) {
        return null;
    }

    if ($filearea !== 'chapter' && $filearea !== 'attachment' && $filearea !== 'contribution') {
        return null;
    }

    require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');

    if (is_null($itemid)) {
        return new portafoliomauri_file_info($browser, $course, $cm, $context, $areas, $filearea);
    }

    $fs = get_file_storage();
    $filepath = is_null($filepath) ? '/' : $filepath;
    $filename = is_null($filename) ? '.' : $filename;
    if (!$storedfile = $fs->get_file($context->id, 'mod_portafoliomauri', $filearea, $itemid, $filepath, $filename)) {
        return null;
    }

    $canwrite = has_capability('mod/portafoliomauri:view', $context);
    $chaptername = $DB->get_field('portafoliomauri_chapters', 'title', array('portafoliomauriid' => $cm->instance, 'id' => $itemid));
    $chaptername = format_string((string)$chaptername, true, array('context' => $context));

    $urlbase = $CFG->wwwroot . '/pluginfile.php';
    return new file_info_stored($browser, $context, $storedfile, $urlbase, $chaptername, true, true, $canwrite, false);
}

/**
 * Serves the portafoliomauri attachments and embedded files. Implements access control.
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool false if file not found, does not return if found
 */
function portafoliomauri_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = array()) {
    global $CFG, $DB, $USER;

    if ($context->contextlevel != CONTEXT_MODULE) {
        return false;
    }

    require_course_login($course, true, $cm);

    if ($filearea !== 'chapter' && $filearea !== 'contribution' && $filearea !== 'attachment') {
        return false;
    }

    if (!has_capability('mod/portafoliomauri:view', $context)) {
        return false;
    }

    require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');

    $chid = (int)array_shift($args);

    if (!$portafoliomauri = $DB->get_record('portafoliomauri', array('id' => $cm->instance))) {
        return false;
    }

    if ($filearea === 'chapter') {
        if (!$chapter = $DB->get_record('portafoliomauri_chapters', array('id' => $chid, 'portafoliomauriid' => $portafoliomauri->id))) {
            return false;
        }
        if ($chapter->userid && $chapter->userid != $USER->id) {
            if (!has_capability('mod/portafoliomauri:viewportafoliomauris', $context)) {
                return false;
            }
            if (!portafoliomauri_can_access_user($cm, $course, $context, (int)$chapter->userid)) {
                return false;
            }
        }
    }

    if ($filearea === 'contribution' || $filearea === 'attachment') {
        if (!$contribution = $DB->get_record('portafoliomauri_contribs', array(
            'id' => $chid,
            'portafoliomauriid' => $portafoliomauri->id,
        ))) {
            return false;
        }
        if ($contribution->userid != $USER->id) {
            if (!empty($contribution->hidden)) {
                return false;
            }
            if (!portafoliomauri_can_access_user($cm, $course, $context, (int)$contribution->userid)) {
                return false;
            }
            $canviewothers = has_capability('mod/portafoliomauri:viewportafoliomauris', $context);
            $isshared = !empty($contribution->shared) && !empty($portafoliomauri->peersharing);
            if (!$canviewothers && !$isshared) {
                return false;
            }
        }
        if (!$chapter = $DB->get_record('portafoliomauri_chapters', array(
            'id' => $contribution->chapterid,
            'portafoliomauriid' => $portafoliomauri->id,
        ))) {
            return false;
        }
        if ($chapter->userid && $chapter->userid != $USER->id) {
            if (!has_capability('mod/portafoliomauri:viewportafoliomauris', $context)) {
                return false;
            }
            if (!portafoliomauri_can_access_user($cm, $course, $context, (int)$chapter->userid)) {
                return false;
            }
        }
    }

    if (isset($chapter)) {
        if ($chapter->hidden && !has_capability('mod/portafoliomauri:viewhiddenchapters', $context)) {
            return false;
        }
    }

    $fs = get_file_storage();
    $relativepath = implode('/', $args);
    $fullpath = "/$context->id/mod_portafoliomauri/$filearea/$chid/$relativepath";

    $file = $fs->get_file_by_hash(sha1($fullpath));
    if (!$file || $file->is_directory()) {
        return false;
    }

    send_stored_file($file, 360, 0, $forcedownload, $options);
}

/**
 * Return a list of page types.
 *
 * @param string $pagetype current page type
 * @param context|null $parentcontext Block's parent context
 * @param context|null $currentcontext Current context of block
 * @return array
 */
function portafoliomauri_page_type_list($pagetype, $parentcontext, $currentcontext): array {
    return array('mod-portafoliomauri-*' => get_string('page-mod-portafoliomauri-x', 'mod_portafoliomauri'));
}

/**
 * Validate comment permissions for a contribution.
 *
 * @param stdClass $opts
 * @return bool
 */
function mod_portafoliomauri_comment_validate($opts): bool {
    global $DB, $USER;

    if ($opts->commentarea != 'portafoliomauri_contribution') {
        return false;
    }

    if (!has_capability('mod/portafoliomauri:view', $opts->context)) {
        return false;
    }

    if (!has_capability('mod/portafoliomauri:viewportafoliomauris', $opts->context)) {
        $userid = $DB->get_field('portafoliomauri_contribs', 'userid', array(
            'id' => $opts->itemid,
            'portafoliomauriid' => $opts->cm->instance,
        ));
        if ($userid != $USER->id) {
            return false;
        }
    }

    return true;
}

/**
 * Automatically grade a user based on chapters contributed to.
 *
 * @param stdClass $portafoliomauri
 * @param int $userid
 * @return void
 */
function portafoliomauri_automatic_grading(stdClass $portafoliomauri, int $userid): void {
    global $DB;

    if (empty($portafoliomauri->automaticgrading)) {
        return;
    }

    $chapters = (int)$DB->count_records_select(
        'portafoliomauri_chapters',
        'portafoliomauriid = :portafoliomauriid AND (userid = 0 OR userid = :userid)',
        array('portafoliomauriid' => $portafoliomauri->id, 'userid' => $userid)
    );

    if ($chapters <= 0) {
        return;
    }

    $sql = "SELECT COUNT(DISTINCT chapterid)
              FROM {portafoliomauri_contribs}
             WHERE userid = :userid AND portafoliomauriid = :portafoliomauriid";
    $complete = (int)$DB->count_records_sql($sql, array('userid' => $userid, 'portafoliomauriid' => $portafoliomauri->id));

    $maxgrade = ($portafoliomauri->grade > 0) ? (float)$portafoliomauri->grade : 100.0;
    $progress = min($maxgrade, ($complete / $chapters) * $maxgrade);

    $grade = new stdClass();
    $grade->userid = $userid;
    $grade->rawgrade = $progress;

    portafoliomauri_grade_item_update($portafoliomauri, array($userid => $grade));
}

/**
 * Check comment view/post permissions.
 *
 * @param stdClass $opts
 * @return array
 */
function mod_portafoliomauri_comment_permissions($opts): array {
    global $DB, $USER;
    $viewcap = true;
    $postcap = true;

    if (!has_capability('mod/portafoliomauri:viewportafoliomauris', $opts->context)) {
        $contribution = $DB->get_record('portafoliomauri_contribs', array('id' => $opts->itemid), 'id, userid', MUST_EXIST);
        if ($contribution->userid != $USER->id) {
            $postcap = false;
        }
    }

    return array('view' => $viewcap, 'post' => $postcap);
}

/**
 * Display user contribution count beside activity name on course page if enabled.
 *
 * @param cm_info $cm
 * @return void
 */
function mod_portafoliomauri_cm_info_view(cm_info $cm): void {
    global $USER, $DB;

    static $enabled = null;
    if ($enabled === null) {
        $enabled = (bool)get_config('portafoliomauri', 'contributioncount');
    }
    if (!$enabled) {
        return;
    }

    $context = $cm->context ?? context_module::instance($cm->id);
    if (!has_capability('mod/portafoliomauri:submitportfolio', $context)) {
        return;
    }

    $count = $DB->count_records('portafoliomauri_contribs', array(
        'portafoliomauriid' => $cm->instance,
        'userid' => $USER->id,
    ));
    $label = get_string('contributions', 'mod_portafoliomauri') . ' ' .
        html_writer::tag('span', $count, array('class' => 'count-inner'));
    $badge = html_writer::tag('span', $label, array('class' => 'portafoliomauri-count'));
    $cm->set_after_link($badge);
}

/**
 * Update completion state for a user if completion is enabled.
 *
 * @param stdClass $course
 * @param stdClass|cm_info $cm
 * @param int $userid
 * @return void
 */
function portafoliomauri_update_completion(stdClass $course, $cm, int $userid): void {
    global $CFG;
    require_once($CFG->libdir . '/completionlib.php');

    $completion = new completion_info($course);
    if ($completion->is_enabled($cm)) {
        $completion->update_state($cm, COMPLETION_UNKNOWN, $userid);
    }
}
