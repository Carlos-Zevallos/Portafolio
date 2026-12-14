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
 * External web services tests for mod_portafoliomauri.
 *
 * @package    mod_portafoliomauri
 * @category   test
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri;

use core_external\external_api;

/**
 * External API tests for mod_portafoliomauri.
 */
final class external_test extends \advanced_testcase {

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    public function test_student_and_teacher_workflow(): void {
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array(
            'course' => $course->id,
            'chapternumber' => 2,
            'automaticgrading' => 1,
            'peersharing' => 1,
        ));

        // Student retrieves portfolio list.
        $this->setUser($student);
        $result = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\get_portfolios_by_courses::execute_returns(),
            \mod_portafoliomauri\external\get_portfolios_by_courses::execute(array($course->id))
        );
        $this->assertCount(1, $result['portafoliomauris']);
        $this->assertEquals($portafoliomauri->id, $result['portafoliomauris'][0]['id']);

        // Student views portfolio and gets chapters.
        $viewres = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\view_portfolio::execute_returns(),
            \mod_portafoliomauri\external\view_portfolio::execute($portafoliomauri->id)
        );
        $this->assertTrue($viewres['status']);

        $chaptersres = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\get_chapters::execute_returns(),
            \mod_portafoliomauri\external\get_chapters::execute($portafoliomauri->id)
        );
        $this->assertCount(2, $chaptersres['chapters']);
        $chapterid = $chaptersres['chapters'][0]['id'];

        // Student saves a contribution.
        $saveres = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\save_contribution::execute_returns(),
            \mod_portafoliomauri\external\save_contribution::execute(
                $portafoliomauri->id,
                $chapterid,
                'First Reflection',
                '<p>My portfolio entry</p>',
                FORMAT_HTML,
                0,
                0,
                1
            )
        );
        $contribid = $saveres['contributionid'];
        $this->assertGreaterThan(0, $contribid);

        // Student reads contributions.
        $contribs = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\get_contributions::execute_returns(),
            \mod_portafoliomauri\external\get_contributions::execute($portafoliomauri->id, $chapterid)
        );
        $this->assertCount(1, $contribs['contributions']);
        $this->assertEquals('First Reflection', $contribs['contributions'][0]['title']);

        // Teacher retrieves submissions and grades student.
        $this->setUser($teacher);
        $subs = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\get_submissions::execute_returns(),
            \mod_portafoliomauri\external\get_submissions::execute($portafoliomauri->id)
        );
        $this->assertCount(1, $subs['submissions']);
        $this->assertEquals(1, $subs['submissions'][0]['contributioncount']);

        $graderes = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\grade_submission::execute_returns(),
            \mod_portafoliomauri\external\grade_submission::execute($portafoliomauri->id, $student->id, 95.0, 'Great work!')
        );
        $this->assertTrue($graderes['status']);

        // Student deletes their contribution.
        $this->setUser($student);
        $delres = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\delete_contribution::execute_returns(),
            \mod_portafoliomauri\external\delete_contribution::execute($contribid)
        );
        $this->assertTrue($delres['status']);
    }
}
