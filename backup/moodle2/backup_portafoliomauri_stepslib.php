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
 * Define all the backup steps that will be used by the backup_portafoliomauri_activity_task
 *
 * @package    mod_portafoliomauri
 * @copyright  2012 Synergy Learning / Manolescu Dorel (based on book module)
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Define the complete portafoliomauri structure for backup, with file and id annotations
 */
class backup_portafoliomauri_activity_structure_step extends backup_activity_structure_step {

    protected function define_structure() {
        $userinfo = $this->get_setting_value('userinfo');

        $portafoliomauri = new backup_nested_element('portafoliomauri', array('id'), array(
            'name', 'intro', 'introformat', 'numbering', 'customtitles', 'revision',
            'timecreated', 'timemodified', 'collapsesubchapters', 'grade', 'printing',
            'peersharing', 'timeofday', 'displayoutline', 'participantadd', 'chapternumber',
            'publishnotification', 'notifyaddentry', 'automaticgrading', 'skipintro',
            'myactivitylink', 'klassenbuchtrainer', 'completioncontributions',
        ));

        $chapters = new backup_nested_element('chapters');
        $chapter = new backup_nested_element('chapter', array('id'), array(
            'pagenum', 'subchapter', 'title', 'content', 'contentformat', 'hidden',
            'timecreated', 'timemodified', 'importsrc', 'userid',
        ));

        $contributions = new backup_nested_element('contributions');
        $contribution = new backup_nested_element('contribution', array('id'), array(
            'chapterid', 'pagenum', 'subchapter', 'title', 'content', 'contentformat',
            'hidden', 'timecreated', 'timemodified', 'userid', 'shared',
        ));

        $statuses = new backup_nested_element('statuses');
        $status = new backup_nested_element('status', array('id'), array(
            'userid', 'status', 'timecreated', 'timemodified',
        ));

        $portafoliomauri->add_child($chapters);
        $chapters->add_child($chapter);
        $chapter->add_child($contributions);
        $contributions->add_child($contribution);
        $portafoliomauri->add_child($statuses);
        $statuses->add_child($status);

        $portafoliomauri->set_source_table('portafoliomauri', array('id' => backup::VAR_ACTIVITYID));
        if ($userinfo) {
            $chapter->set_source_table('portafoliomauri_chapters', array('portafoliomauriid' => backup::VAR_PARENTID));
            $contribution->set_source_table('portafoliomauri_contribs', array('chapterid' => backup::VAR_PARENTID));
            $status->set_source_table('portafoliomauri_status', array('portafoliomauriid' => backup::VAR_PARENTID));
        } else {
            // Only backup teacher template chapters when userinfo is excluded.
            $chapter->set_source_sql(
                'SELECT * FROM {portafoliomauri_chapters} WHERE portafoliomauriid = ? AND userid = 0',
                array(backup::VAR_PARENTID)
            );
        }

        $portafoliomauri->annotate_files('mod_portafoliomauri', 'intro', null);
        $chapter->annotate_files('mod_portafoliomauri', 'chapter', 'id');
        $contribution->annotate_files('mod_portafoliomauri', 'contribution', 'id');
        $contribution->annotate_files('mod_portafoliomauri', 'attachment', 'id');

        if ($userinfo) {
            $chapter->annotate_ids('user', 'userid');
            $contribution->annotate_ids('user', 'userid');
            $status->annotate_ids('user', 'userid');
        }

        return $this->prepare_activity_structure($portafoliomauri);
    }
}
