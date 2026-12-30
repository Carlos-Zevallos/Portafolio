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
 * mod_portafoliomauri data generator
 *
 * @package    mod_portafoliomauri
 * @category   test
 * @copyright  2013 Davo Smith, Synergy Learning
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

class mod_portafoliomauri_generator extends testing_module_generator {

    /** @var int keep track of how many chapters have been created. */
    protected $chaptercount = 0;

    /** @var int keep track of how many contributions have been created. */
    protected $contribcount = 0;

    /**
     * Reset generator counters.
     *
     * @return void
     */
    public function reset(): void {
        $this->chaptercount = 0;
        $this->contribcount = 0;
        parent::reset();
    }

    public function create_instance($record = null, ?array $options = null) {
        global $CFG;
        require_once($CFG->dirroot . '/mod/portafoliomauri/locallib.php');

        $record = (object)(array)$record;

        if (!isset($record->chapternumber)) {
            $record->chapternumber = 1;
        }
        if (!isset($record->grade)) {
            $record->grade = 100;
        }
        if (!isset($record->numbering)) {
            $record->numbering = PORTAFOLIOMAURI_NUM_NUMBERS;
        }
        if (!isset($record->customtitles)) {
            $record->customtitles = 0;
        }

        return parent::create_instance($record, (array)$options);
    }

    public function create_chapter($record = null, ?array $options = null) {
        global $DB;

        $record = (object)(array)$record;
        $this->chaptercount++;

        if (empty($record->portafoliomauriid)) {
            throw new coding_exception('Chapter generator requires $record->portafoliomauriid');
        }

        if (empty($record->title)) {
            $record->title = "Chapter {$this->chaptercount}";
        }
        if (empty($record->pagenum)) {
            $record->pagenum = 1;
        }
        if (!isset($record->subchapter)) {
            $record->subchapter = 0;
        }
        if (!isset($record->hidden)) {
            $record->hidden = 0;
        }
        if (!isset($record->importsrc)) {
            $record->importsrc = '';
        }
        if (!isset($record->content)) {
            $record->content = "Chapter {$this->chaptercount} content";
        }
        if (!isset($record->contentformat)) {
            $record->contentformat = FORMAT_MOODLE;
        }
        if (!isset($record->timecreated)) {
            $record->timecreated = time();
        }
        if (!isset($record->timemodified)) {
            $record->timemodified = time();
        }
        if (!isset($record->userid)) {
            $record->userid = 0;
        }

        $sql = "UPDATE {portafoliomauri_chapters}
                   SET pagenum = pagenum + 1
                 WHERE portafoliomauriid = ? AND pagenum >= ?";
        $DB->execute($sql, array($record->portafoliomauriid, $record->pagenum));
        $record->id = $DB->insert_record('portafoliomauri_chapters', $record);

        $sql = "UPDATE {portafoliomauri}
                   SET revision = revision + 1
                 WHERE id = ?";
        $DB->execute($sql, array($record->portafoliomauriid));

        return $record;
    }

    public function create_content($instance, $record = array()) {
        $record = (array)$record + array(
            'portafoliomauriid' => $instance->id,
        );
        return $this->create_chapter($record);
    }

    /**
     * Create a student contribution for testing.
     *
     * @param array|stdClass $record
     * @return stdClass
     */
    public function create_contribution($record): stdClass {
        global $DB, $USER;

        $record = (object)(array)$record;
        $this->contribcount++;

        if (empty($record->portafoliomauriid) || empty($record->chapterid)) {
            throw new coding_exception('Contribution generator requires portafoliomauriid and chapterid');
        }
        if (!isset($record->userid)) {
            $record->userid = $USER->id;
        }
        if (!isset($record->title)) {
            $record->title = "Contribution {$this->contribcount}";
        }
        if (!isset($record->content)) {
            $record->content = "Contribution {$this->contribcount} content";
        }
        if (!isset($record->contentformat)) {
            $record->contentformat = FORMAT_HTML;
        }
        if (!isset($record->pagenum)) {
            $record->pagenum = 0;
        }
        if (!isset($record->subchapter)) {
            $record->subchapter = 0;
        }
        if (!isset($record->hidden)) {
            $record->hidden = 0;
        }
        if (!isset($record->shared)) {
            $record->shared = 0;
        }
        if (!isset($record->timecreated)) {
            $record->timecreated = time();
        }
        if (!isset($record->timemodified)) {
            $record->timemodified = $record->timecreated;
        }

        $record->id = $DB->insert_record('portafoliomauri_contribs', $record);
        return $record;
    }
}
