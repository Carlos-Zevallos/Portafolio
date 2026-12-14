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
 * Institutional account and Moodle Portfolios integration tests.
 *
 * @package    mod_portafoliomauri
 * @category   test
 * @copyright  2026-2036 Ing. Carlos Zevallos
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace mod_portafoliomauri;

use core_external\external_api;

/**
 * Institutional account tests.
 */
final class institutional_account_test extends \advanced_testcase {

    public function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    public function test_email_validation_blocks_freemail_and_allows_institutional(): void {
        set_config('blockfreemail', 1, 'portafoliomauri');
        set_config('institutionaldomains', '', 'portafoliomauri');

        list($ok1, $err1) = institutional_account::validate_email('docente@gmail.com');
        $this->assertFalse($ok1);
        $this->assertEquals('errorfreemailnotallowed', $err1);

        list($ok2, $err2) = institutional_account::validate_email('docente@universidad.edu.pe');
        $this->assertTrue($ok2);
        $this->assertNull($err2);

        set_config('institutionaldomains', 'universidad.edu.pe, .edu', 'portafoliomauri');
        list($ok3, $err3) = institutional_account::validate_email('docente@empresa.com');
        $this->assertFalse($ok3);
        $this->assertEquals('errordomainnotallowed', $err3);

        list($ok4, $err4) = institutional_account::validate_email('profesor@facultad.universidad.edu.pe');
        $this->assertTrue($ok4);
        $this->assertNull($err4);
    }

    public function test_teacher_account_crud_and_external_api(): void {
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course();
        $teacher = $this->getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $portafoliomauri = $this->getDataGenerator()->create_module('portafoliomauri', array('course' => $course->id));

        $this->setUser($teacher);

        $saved = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\save_institutional_account::execute_returns(),
            \mod_portafoliomauri\external\save_institutional_account::execute(
                $portafoliomauri->cmid,
                'c.zevallos@universidad.edu.pe',
                'Ing. Carlos Zevallos',
                'googledrive',
                'Universidad Nacional',
                true
            )
        );
        $this->assertGreaterThan(0, $saved['accountid']);
        $this->assertEquals('c.zevallos@universidad.edu.pe', $saved['accountemail']);

        $listed = external_api::clean_returnvalue(
            \mod_portafoliomauri\external\get_institutional_accounts::execute_returns(),
            \mod_portafoliomauri\external\get_institutional_accounts::execute($portafoliomauri->cmid)
        );
        $this->assertCount(1, $listed['accounts']);
        $this->assertEquals('googledrive', $listed['accounts'][0]['provider']);

        institutional_account::delete_account((int)$teacher->id, $saved['accountid']);
        $this->assertNull(institutional_account::get_default_account((int)$teacher->id));
    }
}
