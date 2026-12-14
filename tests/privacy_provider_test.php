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
 * Privacy provider tests for mod_portafoliomauri.
 *
 * @package    mod_portafoliomauri
 * @category   test
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri;

use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use mod_portafoliomauri\privacy\provider;

/**
 * Privacy provider tests.
 */
final class privacy_provider_test extends provider_testcase {

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    public function test_get_contexts_export_and_delete(): void {
        global $DB;

        $this->setAdminUser();
        $course = $this->getDataGenerator()->create_course();
        $student1 = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $student2 = $this->getDataGenerator()->create_and_enrol($course, 'student');

        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_portafoliomauri');
        $chapter = $generator->create_chapter(array('portafoliomauriid' => $portafoliomauri->id));

        $generator->create_contribution(array(
            'portafoliomauriid' => $portafoliomauri->id,
            'chapterid' => $chapter->id,
            'userid' => $student1->id,
            'title' => 'Student 1 Entry',
        ));
        $generator->create_contribution(array(
            'portafoliomauriid' => $portafoliomauri->id,
            'chapterid' => $chapter->id,
            'userid' => $student2->id,
            'title' => 'Student 2 Entry',
        ));

        $context = \context_module::instance($portafoliomauri->cmid);

        // Verify contexts for student1.
        $contextlist = provider::get_contexts_for_userid($student1->id);
        $this->assertEquals(array($context->id), $contextlist->get_contextids());

        // Verify userlist.
        $userlist = new userlist($context, 'mod_portafoliomauri');
        provider::get_users_in_context($userlist);
        $this->assertEqualsCanonicalizing(array($student1->id, $student2->id), $userlist->get_userids());

        // Export data for student1.
        $approved = new approved_contextlist($student1, 'mod_portafoliomauri', array($context->id));
        provider::export_user_data($approved);
        $this->assertTrue(writer::with_context($context)->has_any_data());

        // Delete data for student1 only.
        provider::delete_data_for_user($approved);
        $this->assertEquals(0, $DB->count_records('portafoliomauri_contribs', array('userid' => $student1->id)));
        $this->assertEquals(1, $DB->count_records('portafoliomauri_contribs', array('userid' => $student2->id)));

        // Delete data for remaining userlist, teacher template chapter (userid = 0) must remain.
        $approvedusers = new approved_userlist($context, 'mod_portafoliomauri', array($student2->id));
        provider::delete_data_for_users($approvedusers);
        $this->assertEquals(0, $DB->count_records('portafoliomauri_contribs'));
        $this->assertGreaterThan(0, $DB->count_records('portafoliomauri_chapters', array('userid' => 0)));
    }
}
