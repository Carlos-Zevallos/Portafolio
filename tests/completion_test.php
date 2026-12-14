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
 * Custom completion tests for mod_portafoliomauri.
 *
 * @package    mod_portafoliomauri
 * @category   test
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri;

use mod_portafoliomauri\completion\custom_completion;

/**
 * Custom completion tests.
 */
final class completion_test extends \advanced_testcase {

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    public function test_completion_contributions_rule(): void {
        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course(array('enablecompletion' => 1));
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');

        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array(
            'course' => $course->id,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completioncontributionsenabled' => 1,
            'completioncontributions' => 2,
        ));

        $modinfo = get_fast_modinfo($course);
        $cm = $modinfo->get_cm($portafoliomauri->cmid);
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');
        $chapter = $generator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));

        $completion = new custom_completion($cm, $student->id);
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_state('completioncontributions'));

        $generator->create_contribution(array(
            'portafoliomauriid' => $portafoliomauri->id,
            'chapterid' => $chapter->id,
            'userid' => $student->id,
        ));
        $this->assertEquals(COMPLETION_INCOMPLETE, $completion->get_state('completioncontributions'));

        $generator->create_contribution(array(
            'portafoliomauriid' => $portafoliomauri->id,
            'chapterid' => $chapter->id,
            'userid' => $student->id,
        ));
        $this->assertEquals(COMPLETION_COMPLETE, $completion->get_state('completioncontributions'));
    }
}
