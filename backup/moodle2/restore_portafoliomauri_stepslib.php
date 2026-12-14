<?php
// This file is part of Moodle - http://moodle.org/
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
 * Define all the restore steps that will be used by the restore_portafoliomauri_activity_task
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel (based on book module)
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Structure step to restore one portafoliomauri activity
 */
class restore_portafoliomauri_activity_structure_step extends restore_activity_structure_step {

    protected function define_structure() {
        $paths = array();
        $userinfo = $this->get_setting_value('userinfo');

        $paths[] = new restore_path_element('portafoliomauri', '/activity/portafoliomauri');
        $paths[] = new restore_path_element('portafoliomauri_chapter', '/activity/portafoliomauri/chapters/chapter');
        if ($userinfo) {
            $paths[] = new restore_path_element(
                'portafoliomauri_contribution',
                '/activity/portafoliomauri/chapters/chapter/contributions/contribution'
            );
            $paths[] = new restore_path_element('portafoliomauri_status', '/activity/portafoliomauri/statuses/status');
        }

        return $this->prepare_activity_structure($paths);
    }

    protected function process_portafoliomauri($data) {
        global $DB;

        $data = (object)$data;
        $data->course = $this->get_courseid();
        $data->timecreated = isset($data->timecreated) ? $this->apply_date_offset($data->timecreated) : time();
        $data->timemodified = isset($data->timemodified) ? $this->apply_date_offset($data->timemodified) : time();

        $newitemid = $DB->insert_record('portafoliomauri', $data);
        $this->apply_activity_instance($newitemid);
    }

    protected function process_portafoliomauri_chapter($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->portafoliomauriid = $this->get_new_parentid('portafoliomauri');
        $data->userid = !empty($data->userid) ? (int)$this->get_mappingid('user', $data->userid) : 0;
        if (isset($data->timemcreated) && !isset($data->timecreated)) {
            $data->timecreated = $data->timemcreated;
        }
        $data->timecreated = !empty($data->timecreated) ? $this->apply_date_offset($data->timecreated) : time();
        $data->timemodified = !empty($data->timemodified) ? $this->apply_date_offset($data->timemodified) : time();
        if (!isset($data->importsrc)) {
            $data->importsrc = '';
        }

        $newitemid = $DB->insert_record('portafoliomauri_chapters', $data);
        $this->set_mapping('portafoliomauri_chapter', $oldid, $newitemid, true);
    }

    protected function process_portafoliomauri_contribution($data) {
        global $DB;

        $data = (object)$data;
        $oldid = $data->id;
        $data->chapterid = $this->get_new_parentid('portafoliomauri_chapter');
        $data->portafoliomauriid = $this->get_new_parentid('portafoliomauri');
        if (isset($data->timemcreated) && !isset($data->timecreated)) {
            $data->timecreated = $data->timemcreated;
        }
        $data->timecreated = !empty($data->timecreated) ? $this->apply_date_offset($data->timecreated) : time();
        $data->timemodified = !empty($data->timemodified) ? $this->apply_date_offset($data->timemodified) : time();
        $data->userid = (int)$this->get_mappingid('user', $data->userid);
        if (!isset($data->shared)) {
            $data->shared = 0;
        }

        $newitemid = $DB->insert_record('portafoliomauri_contribs', $data);
        $this->set_mapping('portafoliomauri_contribution', $oldid, $newitemid, true);
    }

    protected function process_portafoliomauri_status($data) {
        global $DB;

        $data = (object)$data;
        $data->portafoliomauriid = $this->get_new_parentid('portafoliomauri');
        $data->userid = (int)$this->get_mappingid('user', $data->userid);
        $data->timecreated = !empty($data->timecreated) ? $this->apply_date_offset($data->timecreated) : time();
        $data->timemodified = !empty($data->timemodified) ? $this->apply_date_offset($data->timemodified) : time();

        $DB->insert_record('portafoliomauri_status', $data);
    }

    protected function after_execute() {
        $this->add_related_files('mod_portafoliomauri', 'intro', null);
        $this->add_related_files('mod_portafoliomauri', 'chapter', 'portafoliomauri_chapter');
        $this->add_related_files('mod_portafoliomauri', 'contribution', 'portafoliomauri_contribution');
        $this->add_related_files('mod_portafoliomauri', 'attachment', 'portafoliomauri_contribution');
    }
}
